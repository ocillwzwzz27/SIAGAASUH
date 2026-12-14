<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CareSession;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = CareSession::with(['parent', 'caregiver', 'child'])
            ->whereNotIn('status', ['ditolak', 'dibatalkan']);

        if ($request->filled('status') && in_array($request->status, ['belum_bayar', 'pending', 'lunas', 'gagal'], true)) {
            $query->where('status_pembayaran', $request->status);
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('order_id', 'like', "%{$keyword}%")
                    ->orWhereHas('parent', fn ($p) => $p->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('caregiver', fn ($c) => $c->where('name', 'like', "%{$keyword}%"));
            });
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'total_lunas' => (float) CareSession::where('status_pembayaran', 'lunas')->sum('total_biaya'),
            'count_lunas' => CareSession::where('status_pembayaran', 'lunas')->count(),
            'count_belum' => CareSession::whereNotIn('status', ['ditolak', 'dibatalkan'])
                ->whereIn('status_pembayaran', ['belum_bayar', 'pending'])
                ->count(),
        ];

        return view('admin.payments.index', compact('transactions', 'summary'));
    }

    public function confirm($id)
    {
        $session = CareSession::with(['parent', 'caregiver'])->findOrFail($id);

        if ($session->status_pembayaran === 'lunas') {
            return back()->with('success', 'Transaksi ini sudah berstatus Lunas.');
        }

        $session->markAsPaid('konfirmasi_admin');

        ActivityLog::record(
            'Konfirmasi Pembayaran',
            "Menandai sesi #{$session->id} ({$session->order_id}) sebagai LUNAS secara manual",
            CareSession::class,
            $session->id
        );

        return back()->with('success', 'Pembayaran sesi #' . $session->id . ' dikonfirmasi LUNAS.');
    }
}
