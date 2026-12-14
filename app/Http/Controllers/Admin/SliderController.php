<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Slider;
use Illuminate\Http\Request;

class SliderController extends Controller
{
    public function index()
    {
        $sliders = Slider::orderBy('sort_order')->latest()->get();
        return view('admin.sliders.index', compact('sliders'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:120',
            'subtitle' => 'nullable|string|max:255',
            'badge_text' => 'nullable|string|max:50',
            'cta_label' => 'required|string|max:50',
            'cta_url' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $data = $request->only(['title', 'subtitle', 'badge_text', 'cta_label', 'cta_url']);
        $data['sort_order'] = (int) ($request->sort_order ?? 0);
        $data['is_active'] = true;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('sliders', 'public');
        }

        $slider = Slider::create($data);

        ActivityLog::record('Tambah Slider', "Menambahkan banner promo: {$slider->title}", Slider::class, $slider->id);

        return back()->with('success', 'Banner slider berhasil ditambahkan!');
    }

    public function toggle($id)
    {
        $slider = Slider::findOrFail($id);
        $slider->update(['is_active' => !$slider->is_active]);

        ActivityLog::record('Status Slider', ($slider->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " banner: {$slider->title}", Slider::class, $slider->id);

        return back()->with('success', 'Status banner berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $slider = Slider::findOrFail($id);
        $title = $slider->title;
        $slider->delete();

        ActivityLog::record('Hapus Slider', "Menghapus banner: {$title}", Slider::class, (int) $id);

        return back()->with('success', 'Banner slider berhasil dihapus.');
    }
}
