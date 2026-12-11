<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = AppNotification::where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function markRead($id)
    {
        $notif = AppNotification::where('user_id', auth()->id())->findOrFail($id);
        $notif->update(['sudah_dibaca' => true]);

        return back();
    }

    public function markAllRead()
    {
        AppNotification::where('user_id', auth()->id())
            ->where('sudah_dibaca', false)
            ->update(['sudah_dibaca' => true]);

        return back()->with('success', 'Semua notifikasi admin ditandai sudah dibaca.');
    }

    public function destroy($id)
    {
        $notif = AppNotification::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $notif->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    public function destroyAll()
    {
        AppNotification::where('user_id', auth()->id())->delete();

        return back()->with('success', 'Semua notifikasi berhasil dihapus.');
    }
}
