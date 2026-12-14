<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\CareSession;
use App\Models\Child;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SessionController extends Controller
{
    public function create(Request $request)
    {
        $caregiverId = $request->caregiver_id;
        $caregiver = User::with('caregiverProfile')
            ->where('role', 'pengasuh')
            ->whereHas('caregiverProfile', fn($q) => $q->where('status_verifikasi', 'terverifikasi'))
            ->findOrFail($caregiverId);

        $children = auth()->user()->children()->with('devices')->get();

        return view('parent.sessions.create', compact('caregiver', 'children'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'caregiver_id' => 'required|exists:users,id',
            'child_id' => 'required|exists:children,id',
            'jenis_layanan' => 'required|in:harian,darurat,malam',
            'catatan_orang_tua' => 'nullable|string|max:500',
        ]);

        // Pastikan pengasuh valid & sudah terverifikasi
        $caregiver = User::with('caregiverProfile')
            ->where('role', 'pengasuh')
            ->whereHas('caregiverProfile', fn($q) => $q->where('status_verifikasi', 'terverifikasi'))
            ->find($request->caregiver_id);

        if (!$caregiver) {
            return back()->with('error', 'Pengasuh yang dipilih belum terverifikasi atau tidak tersedia.');
        }

        $child = Child::where('parent_id', auth()->id())->findOrFail($request->child_id);

        // Cek sesi aktif
        $sesiAktif = CareSession::where('parent_id', auth()->id())
            ->whereIn('status', ['menunggu', 'berjalan'])
            ->exists();

        if ($sesiAktif) {
            return back()->with('error', 'Anda masih memiliki sesi yang aktif atau menunggu konfirmasi.');
        }

        $profile = $caregiver->caregiverProfile;
        $totalBiaya = match ($request->jenis_layanan) {
            'darurat' => $profile?->tarif_darurat ?? 200000,
            'malam' => $profile?->tarif_malam ?? 180000,
            default => $profile?->tarif_harian ?? 150000,
        };

        $session = CareSession::create([
            'parent_id' => auth()->id(),
            'caregiver_id' => $caregiver->id,
            'child_id' => $child->id,
            'jenis_layanan' => $request->jenis_layanan,
            'catatan_orang_tua' => $request->catatan_orang_tua,
            'status' => 'menunggu',
            'total_biaya' => $totalBiaya,
            'status_pembayaran' => 'belum_bayar',
        ]);

        $session->update(['order_id' => 'SGA-' . $session->id . '-' . time()]);

        // Notifikasi ke pengasuh
        AppNotification::kirim(
            $caregiver->id,
            '📋 Permintaan Sesi Pengasuhan Baru',
            auth()->user()->name . ' meminta Anda untuk mengasuh ' . $child->nama . '. Silakan konfirmasi.',
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Buat Sesi Pengasuhan',
            "Memesan layanan {$session->jenis_layanan} untuk {$child->nama} bersama pengasuh {$caregiver->name} (#{$session->id})",
            CareSession::class,
            $session->id
        );

        return redirect()
            ->route('parent.sessions.show', $session->id)
            ->with('success', 'Permintaan sesi berhasil dikirim! Menunggu konfirmasi pengasuh.');
    }

    public function show($id)
    {
        $session = CareSession::with([
            'caregiver.caregiverProfile',
            'child',
            'checkins',
            'sensorReadings' => fn($q) => $q->latest()->take(20),
        ])->where('parent_id', auth()->id())->findOrFail($id);

        return view('parent.sessions.show', compact('session'));
    }

    public function index()
    {
        $sessions = CareSession::with(['caregiver', 'child'])
            ->where('parent_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('parent.sessions.index', compact('sessions'));
    }

    public function cancel($id)
    {
        $session = CareSession::where('parent_id', auth()->id())
            ->where('status', 'menunggu')
            ->findOrFail($id);

        if ($session->status_pembayaran === 'lunas') {
            return back()->with('error', 'Sesi yang sudah lunas tidak dapat dibatalkan sepihak. Silakan hubungi Admin PT atau Mitra Pengasuh.');
        }

        $session->update(['status' => 'dibatalkan']);

        AppNotification::kirim(
            $session->caregiver_id,
            'Sesi Dibatalkan',
            auth()->user()->name . ' membatalkan permintaan sesi pengasuhan.',
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Batalkan Sesi',
            "Membatalkan permintaan sesi pengasuhan #{$session->id}",
            CareSession::class,
            $session->id
        );

        return back()->with('success', 'Sesi berhasil dibatalkan.');
    }

    public function rate(Request $request, $id)
    {
        $session = CareSession::with('caregiver.caregiverProfile')
            ->where('parent_id', auth()->id())
            ->where('status', 'selesai')
            ->findOrFail($id);

        if ($session->rating !== null) {
            return back()->with('error', 'Anda sudah memberikan penilaian untuk sesi ini.');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'ulasan' => 'nullable|string|max:500',
        ]);

        $session->update([
            'rating' => $request->rating,
            'ulasan' => $request->ulasan,
        ]);

        // Hitung ulang rata-rata rating & total ulasan pada profil mitra pengasuh
        $stats = CareSession::where('caregiver_id', $session->caregiver_id)
            ->whereNotNull('rating')
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
            ->first();

        if ($session->caregiver?->caregiverProfile) {
            $session->caregiver->caregiverProfile->update([
                'rating' => round((float) ($stats->avg_rating ?? $request->rating), 2),
                'total_ulasan' => (int) ($stats->total ?? 1),
            ]);
        }

        AppNotification::kirim(
            $session->caregiver_id,
            '⭐ Penilaian Baru dari Orang Tua',
            auth()->user()->name . " memberi rating {$request->rating}/5 untuk sesi pengasuhan." . ($request->ulasan ? ' Ulasan: "' . $request->ulasan . '"' : ''),
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Beri Ulasan Sesi',
            "Memberikan rating {$request->rating}/5 untuk sesi #{$session->id}",
            CareSession::class,
            $session->id
        );

        return back()->with('success', 'Terima kasih! Rating dan ulasan Anda berhasil disimpan.');
    }

    public function monitor($id)
    {
        $session = CareSession::with([
            'child.devices',
            'caregiver.caregiverProfile',
            'latestReading',
            'checkins',
            'latestCheckin'
        ])
            ->where('parent_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        // Awal interval 5 menit yang sedang berjalan
        $now = now();
        $currentBucketStart = $now
            ->copy()
            ->startOfMinute()
            ->setMinute(intdiv($now->minute, 5) * 5);

        // Ambil rata-rata BPM dari interval 5 menit yang sudah selesai
        $readings = $session
            ->sensorReadings()
            ->where('bpm', '>', 0)
            ->where('recorded_at', '<', $currentBucketStart)
            ->selectRaw('
            DATE(recorded_at) as bucket_date,
            HOUR(recorded_at) as bucket_hour,
            FLOOR(MINUTE(recorded_at) / 5) as bucket_index,
            ROUND(AVG(bpm)) as average_bpm,
            MIN(bpm) as min_bpm,
            MAX(bpm) as max_bpm,
            COUNT(*) as total_samples
        ')
            ->groupByRaw('
            DATE(recorded_at),
            HOUR(recorded_at),
            FLOOR(MINUTE(recorded_at) / 5)
        ')
            ->orderByDesc('bucket_date')
            ->orderByDesc('bucket_hour')
            ->orderByDesc('bucket_index')
            ->limit(10)
            ->get();

        return view('parent.sessions.monitor', compact(
            'session',
            'readings'
        ));
    }

    // API untuk polling data sensor real-time
    // API untuk polling data sensor real-time

    public function latestSensor($id)
    {
        $session = CareSession::with(['latestReading', 'latestCheckin'])
            ->where('parent_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        $reading = $session->latestReading;
        $checkin = $session->latestCheckin;

        // Ambil kejadian pintu terbuka terakhir.
        $latestDoorAlert = AppNotification::where(
            'session_id',
            $session->id
        )
            ->where('judul', 'PERINGATAN Sensor Pintu')
            ->latest('id')
            ->first();

        // Ambil status konfirmasi dari filter SensorController.
        $filter = Cache::get("sensor_filter_session_{$session->id}", []);

        $bpm = $reading?->bpm !== null
            ? (int) $reading->bpm
            : 0;

        $spo2 = $reading?->spo2 !== null
            ? (int) $reading->spo2
            : null;

        // Data dianggap tidak segar jika tidak ada pembacaan selama 10 detik.
        $fresh = $reading &&
            $reading->recorded_at &&
            \Carbon\Carbon::parse($reading->recorded_at)->diffInSeconds(now()) <= 10;

        // BPM 0 atau data kedaluwarsa = tidak ada sinyal.
        if (!$fresh || $bpm <= 0) {
            $statusBpm = 'no_signal';
        } elseif (
            ($filter['bpm_count'] ?? 0) >= 3 &&
            in_array($filter['bpm_type'] ?? null, ['rendah', 'tinggi'], true)
        ) {
            $statusBpm = $filter['bpm_type'];
        } else {
            $statusBpm = 'normal';
        }

        // SpO2 juga mengikuti konfirmasi tiga pembacaan.
        if (!$fresh || $spo2 === null || $spo2 <= 0) {
            $statusSpo2 = 'no_signal';
        } elseif (($filter['spo2_count'] ?? 0) >= 3) {
            $statusSpo2 = 'rendah';
        } else {
            $statusSpo2 = 'normal';
        }

        return response()->json([
            'latest_door_alert' => $latestDoorAlert ? [
                'id' => $latestDoorAlert->id,
                'pesan' => $latestDoorAlert->pesan,
                'created_at' => $latestDoorAlert
                    ->created_at
                    ->format('H:i:s'),
            ] : null,
            'bpm' => $reading?->bpm,
            'spo2' => $reading?->spo2,
            'reed_status' => $reading?->reed_status,
            'latitude' => $session->caregiver_lat ?? $reading?->latitude,
            'longitude' => $session->caregiver_lng ?? $reading?->longitude,
            'location_name' => $session->caregiver_lat !== null
                ? ('Lokasi Live Pengasuh' . ($session->caregiver_location_at ? ' (' . $session->caregiver_location_at->diffForHumans() . ')' : ''))
                : $reading?->location_name,
            'recorded_at' => $reading?->recorded_at?->diffForHumans(),
            // Status ini digunakan oleh monitor.js.
            'status_bpm' => $statusBpm,
            'status_spo2' => $statusSpo2,
            'checkin_count' => $session->checkins()->count(),
            'latest_checkin' => $checkin ? [
                'id' => $checkin->id,
                'foto_url' => asset('storage/' . $checkin->foto_path),
                'catatan' => $checkin->catatan,
                'checked_in_at_time' => $checkin->checked_in_at->format('H:i'),
                'checked_in_at_human' => $checkin->checked_in_at->diffForHumans(),
            ] : null,
        ]);
    }

    public function historySensor($id)
    {
        $session = CareSession::where('parent_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        // Awal interval 5 menit yang sedang berjalan.
        $now = now();

        $currentBucketStart = $now
            ->copy()
            ->startOfMinute()
            ->setMinute(intdiv($now->minute, 5) * 5);

        $readings = $session
            ->sensorReadings()
            ->where('bpm', '>', 0)
            ->where('recorded_at', '<', $currentBucketStart)
            ->selectRaw('
            DATE(recorded_at) as bucket_date,
            HOUR(recorded_at) as bucket_hour,
            FLOOR(MINUTE(recorded_at) / 5) as bucket_index,
            ROUND(AVG(bpm)) as average_bpm,
            MIN(bpm) as min_bpm,
            MAX(bpm) as max_bpm,
            COUNT(*) as total_samples
        ')
            ->groupByRaw('
            DATE(recorded_at),
            HOUR(recorded_at),
            FLOOR(MINUTE(recorded_at) / 5)
        ')
            ->orderByDesc('bucket_date')
            ->orderByDesc('bucket_hour')
            ->orderByDesc('bucket_index')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'readings' => $readings,
        ]);
    }
}
