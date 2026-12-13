<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = [
            'app_name' => Setting::getValue('app_name', 'SiagaAsuh'),
            'app_tagline' => Setting::getValue('app_tagline', 'Pengasuh Terpercaya Kapan Saja'),
            'cs_whatsapp' => Setting::getValue('cs_whatsapp', '081234567890'),
            'bank_info' => Setting::getValue('bank_info', 'BCA 1234567890 a.n. PT SiagaAsuh Indonesia'),
            'bpm_min' => Setting::getValue('bpm_min', '60'),
            'bpm_max' => Setting::getValue('bpm_max', '140'),
            'logo_full' => Setting::getValue('logo_full'),
            'logo_card' => Setting::getValue('logo_card'),
            'logo_icon' => Setting::getValue('logo_icon'),
            'qris_image' => Setting::getValue('qris_image'),
        ];

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:60',
            'app_tagline' => 'required|string|max:120',
            'cs_whatsapp' => 'required|string|max:25',
            'bank_info' => 'required|string|max:250',
            'bpm_min' => 'required|integer|min:30|max:100',
            'bpm_max' => 'required|integer|min:100|max:220',
            'logo_full' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_card' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_icon' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        foreach (['app_name', 'app_tagline', 'cs_whatsapp', 'bank_info', 'bpm_min', 'bpm_max'] as $key) {
            Setting::setValue($key, (string) $request->input($key));
        }

        foreach (['logo_full', 'logo_card', 'logo_icon', 'qris_image'] as $imgKey) {
            if ($request->hasFile($imgKey)) {
                $path = $request->file($imgKey)->store('branding', 'public');
                Setting::setValue($imgKey, $path);
            }
        }

        ActivityLog::record(
            'Pengaturan Situs',
            'Memperbarui pengaturan situs, logo branding, atau parameter IoT'
        );

        return back()->with('success', 'Pengaturan situs & logo berhasil disimpan!');
    }
}
