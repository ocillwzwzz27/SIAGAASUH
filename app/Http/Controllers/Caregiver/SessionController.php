<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CareSession;
use App\Models\SessionCheckin;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $query = CareSession::with(['parent', 'child'])
            ->where('caregiver_id', auth()->id());

        if ($request->filled('status') && in_array($request->status, ['menunggu', 'berjalan', 'selesai', 'ditolak', 'dibatalkan'])) {
            $query->where('status', $request->status);
        }

        $sessions = $query->latest()->paginate(10)->withQueryString();

        return view('caregiver.sessions.index', compact('sessions'));
    }

    public function confirm(Request $request, $id)
    {
        $session = CareSession::with('child')
            ->where('caregiver_id', auth()->id())
            ->where('status', 'menunggu')
            ->findOrFail($id);

        $request->validate([
            'action' => 'required|in:terima,tolak',
        ]);

        if ($request->action === 'terima') {
            $profile = auth()->user()->caregiverProfile;
            if (!$profile || $profile->status_verifikasi !== 'terverifikasi') {
                return back()->with('error', 'Akun Anda belum terverifikasi admin sehingga belum dapat menerima sesi.');
            }

            $adaSesiBerjalan = CareSession::where('caregiver_id', auth()->id())
                ->where('status', 'berjalan')
                ->exists();

            if ($adaSesiBerjalan) {
                return back()->with('error', 'Anda masih memiliki sesi yang sedang berjalan. Selesaikan sesi aktif terlebih dahulu.');
            }

            $session->update([
                'status' => 'berjalan',
                'started_at' => now(),
            ]);

            AppNotification::kirim(
                $session->parent_id,
                '✅ Sesi Pengasuhan Dikonfirmasi!',
                auth()->user()->name . ' telah menerima permintaan Anda. Sesi dimulai sekarang.',
                'layanan',
                $session->id
            );

            ActivityLog::record(
                'Terima Sesi',
                auth()->user()->name . " menerima sesi pengasuhan #{$session->id} untuk {$session->child->nama}",
                CareSession::class,
                $session->id
            );

            return back()->with('success', 'Sesi pengasuhan diterima dan resmi berjalan.');
        }

        $session->update(['status' => 'ditolak']);

        AppNotification::kirim(
            $session->parent_id,
            '❌ Permintaan Sesi Ditolak',
            auth()->user()->name . ' tidak dapat menerima permintaan pengasuhan saat ini.',
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Tolak Sesi',
            auth()->user()->name . " menolak permintaan sesi pengasuhan #{$session->id}",
            CareSession::class,
            $session->id
        );

        return back()->with('success', 'Permintaan sesi telah ditolak.');
    }

    public function end(Request $request, $id)
    {
        $session = CareSession::with('child')
            ->where('caregiver_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        $request->validate([
            'ringkasan' => 'required|string|min:20',
        ]);

        $session->update([
            'status' => 'selesai',
            'ended_at' => now(),
            'ringkasan' => $request->ringkasan,
        ]);

        AppNotification::kirim(
            $session->parent_id,
            '🏁 Sesi Pengasuhan Selesai',
            'Sesi pengasuhan untuk ' . $session->child->nama . ' telah selesai. Ringkasan: ' . substr($request->ringkasan, 0, 100) . '...',
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Akhiri Sesi',
            auth()->user()->name . " menyelesaikan sesi pengasuhan #{$session->id} untuk {$session->child->nama}",
            CareSession::class,
            $session->id
        );

        return redirect()->route('caregiver.sessions.index')
            ->with('success', 'Sesi berhasil diakhiri. Terima kasih!');
    }

    public function checkin(Request $request, $id)
    {
        $session = CareSession::with('child')
            ->where('caregiver_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        $request->validate([
            'foto_base64' => 'required_without:foto|nullable|string',
            'foto' => 'required_without:foto_base64|nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'catatan' => 'nullable|string|max:300',
        ]);

        if ($request->filled('foto_base64')) {
            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $request->foto_base64, $matches)) {
                return back()->with('error', 'Format foto kamera tidak valid. Silakan ambil ulang foto.');
            }
            $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
            $binary = base64_decode($matches[2], true);
            if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
                return back()->with('error', 'Ukuran foto terlalu besar atau rusak. Silakan ambil ulang.');
            }
            $path = 'checkins/' . Str::uuid() . '.' . $ext;
            Storage::disk('public')->put($path, $binary);
        } else {
            $path = $request->file('foto')->store('checkins', 'public');
        }

        $checkin = SessionCheckin::create([
            'session_id' => $session->id,
            'caregiver_id' => auth()->id(),
            'foto_path' => $path,
            'catatan' => $request->catatan,
            'checked_in_at' => now(),
        ]);

        AppNotification::kirim(
            $session->parent_id,
            '📸 Foto Kondisi Anak Terbaru',
            auth()->user()->name . ' baru saja mengirimkan foto kamera langsung kondisi ' . $session->child->nama . ($request->catatan ? ': "' . $request->catatan . '"' : '.'),
            'layanan',
            $session->id
        );

        ActivityLog::record(
            'Check-in Foto Sesi',
            auth()->user()->name . " mengirim foto kondisi {$session->child->nama} pada sesi #{$session->id}",
            SessionCheckin::class,
            $checkin->id
        );

        return back()->with('success', 'Foto kamera kondisi anak berhasil dikirim ke orang tua!');
    }

    public function updateLocation(Request $request, $id)
    {
        $session = CareSession::where('caregiver_id', auth()->id())
            ->where('status', 'berjalan')
            ->findOrFail($id);

        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $session->update([
            'caregiver_lat' => $request->latitude,
            'caregiver_lng' => $request->longitude,
            'caregiver_location_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'updated_at' => $session->caregiver_location_at->format('H:i:s') . ' WIB',
        ]);
    }
}
