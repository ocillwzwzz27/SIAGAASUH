<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::latest()->paginate(15);
        return view('admin.announcements.index', compact('announcements'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'category' => 'required|string|max:60',
            'content' => 'required|string|min:10',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(['title', 'category', 'content']);
        $data['is_published'] = true;
        $data['published_at'] = now();

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('announcements', 'public');
        }

        $item = Announcement::create($data);

        ActivityLog::record('Tambah Berita', "Menerbitkan artikel: {$item->title}", Announcement::class, $item->id);

        return back()->with('success', 'Berita & edukasi berhasil diterbitkan!');
    }

    public function toggle($id)
    {
        $item = Announcement::findOrFail($id);
        $item->update(['is_published' => !$item->is_published]);

        ActivityLog::record('Status Berita', ($item->is_published ? 'Menerbitkan' : 'Menyembunyikan') . " berita: {$item->title}", Announcement::class, $item->id);

        return back()->with('success', 'Status publikasi berita berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $item = Announcement::findOrFail($id);
        $title = $item->title;
        $item->delete();

        ActivityLog::record('Hapus Berita', "Menghapus berita: {$title}", Announcement::class, (int) $id);

        return back()->with('success', 'Berita berhasil dihapus.');
    }
}
