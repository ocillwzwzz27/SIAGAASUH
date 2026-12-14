<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Device;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $query = Device::with(['child.parent']);

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('device_code', 'like', "%{$keyword}%")
                    ->orWhere('nama_perangkat', 'like', "%{$keyword}%")
                    ->orWhereHas('child', fn ($c) => $c->where('nama', 'like', "%{$keyword}%"))
                    ->orWhereHas('child.parent', fn ($p) => $p->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($request->filled('status') && in_array($request->status, ['aktif', 'nonaktif'], true)) {
            $query->where('aktif', $request->status === 'aktif');
        }

        $devices = $query->latest()->paginate(15)->withQueryString();

        return view('admin.devices.index', compact('devices'));
    }

    public function toggle($id)
    {
        $device = Device::findOrFail($id);
        $device->update(['aktif' => !$device->aktif]);

        ActivityLog::record(
            'Status Perangkat IoT',
            ($device->aktif ? 'Mengaktifkan' : 'Menonaktifkan') . " perangkat {$device->device_code}",
            Device::class,
            $device->id
        );

        return back()->with('success', 'Status perangkat ' . $device->device_code . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $device = Device::findOrFail($id);
        $code = $device->device_code;
        $device->delete();

        ActivityLog::record('Hapus Perangkat IoT', "Menghapus perangkat {$code}", Device::class, (int) $id);

        return back()->with('success', 'Perangkat IoT berhasil dihapus.');
    }
}
