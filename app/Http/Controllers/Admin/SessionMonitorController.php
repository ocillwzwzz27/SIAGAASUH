<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareSession;
use Illuminate\Http\Request;

class SessionMonitorController extends Controller
{
    public function index(Request $request)
    {
        $query = CareSession::with(['parent', 'caregiver', 'child', 'latestReading']);

        if ($request->filled('status') && in_array($request->status, ['menunggu', 'berjalan', 'selesai', 'ditolak', 'dibatalkan'])) {
            $query->where('status', $request->status);
        }

        if ($request->filled('pembayaran') && in_array($request->pembayaran, ['lunas', 'belum_bayar', 'pending', 'gagal'])) {
            $query->where('status_pembayaran', $request->pembayaran);
        }

        $sessions = $query->latest()->paginate(15)->withQueryString();

        return view('admin.sessions.index', compact('sessions'));
    }

    public function show($id)
    {
        $session = CareSession::with([
            'parent',
            'caregiver',
            'child',
            'latestReading',
            'checkins',
            'sensorReadings' => fn ($q) => $q->latest()->take(50),
        ])->findOrFail($id);

        return view('admin.sessions.show', compact('session'));
    }
}
