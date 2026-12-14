<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CareSession;
use App\Models\CaregiverProfile;
use App\Models\SensorReading;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_pengguna' => User::count(),
            'total_orang_tua' => User::where('role', 'orang_tua')->count(),
            'total_pengasuh' => User::where('role', 'pengasuh')->count(),
            'pengasuh_menunggu' => CaregiverProfile::where('status_verifikasi', 'menunggu')->count(),
            'pengasuh_terverifikasi' => CaregiverProfile::where('status_verifikasi', 'terverifikasi')->count(),
            'sesi_aktif' => CareSession::where('status', 'berjalan')->count(),
            'total_sesi' => CareSession::count(),
            'sesi_lunas' => CareSession::where('status_pembayaran', 'lunas')->count(),
            'total_pemasukan' => CareSession::where('status_pembayaran', 'lunas')->sum('total_biaya'),
        ];

        $pengasuh_menunggu = CaregiverProfile::with('user')
            ->where('status_verifikasi', 'menunggu')
            ->latest()
            ->take(5)
            ->get();

        $sesi_terbaru = CareSession::with(['parent', 'caregiver', 'child'])
            ->latest()
            ->take(5)
            ->get();

        // Tren 7 hari terakhir (jumlah sesi & pendapatan)
        $chartDays = collect(range(6, 0))->map(function ($daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            $count = CareSession::whereDate('created_at', $date)->count();
            $revenue = CareSession::where('status_pembayaran', 'lunas')
                ->whereDate('paid_at', $date)
                ->sum('total_biaya');

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d M'),
                'sessions' => $count,
                'revenue' => (float) $revenue,
            ];
        });

        // Peringatan IoT Kritis Terbaru (BPM 1-59 / > 140 atau Sensor Pintu terbuka; BPM 0 = no_signal)
        $alert_kritis = SensorReading::with(['session.child', 'session.caregiver'])
            ->where(function ($q) {
                $q->whereBetween('bpm', [1, 59])
                    ->orWhere('bpm', '>', 140)
                    ->orWhere('reed_status', true);
            })
            ->latest('recorded_at')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'pengasuh_menunggu',
            'sesi_terbaru',
            'chartDays',
            'alert_kritis'
        ));
    }

    public function exportSessions()
    {
        $sessions = CareSession::with(['parent', 'caregiver', 'child'])
            ->latest()
            ->get();

        $filename = 'siagasuh-laporan-sesi-' . now()->format('Y-m-d') . '.csv';

        ActivityLog::record(
            'Export Laporan',
            'Mengunduh laporan CSV sesi pengasuhan (' . $sessions->count() . ' data)'
        );

        return response()->streamDownload(function () use ($sessions) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID Sesi', 'Order ID', 'Tanggal', 'Orang Tua', 'Anak',
                'Pengasuh', 'Layanan', 'Status Sesi', 'Status Pembayaran',
                'Total Biaya (Rp)', 'Rating',
            ]);

            foreach ($sessions as $s) {
                fputcsv($out, [
                    $s->id,
                    $s->order_id ?? '-',
                    $s->created_at->format('Y-m-d H:i'),
                    $s->parent->name ?? '-',
                    $s->child->nama ?? '-',
                    $s->caregiver->name ?? '-',
                    strtoupper($s->jenis_layanan),
                    ucfirst($s->status),
                    strtoupper($s->status_pembayaran ?? 'belum_bayar'),
                    (float) ($s->total_biaya ?? 0),
                    $s->rating ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
