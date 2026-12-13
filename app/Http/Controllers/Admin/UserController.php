<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CaregiverProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'role' => 'required|in:admin,orang_tua,pengasuh',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        if ($user->role === 'pengasuh') {
            CaregiverProfile::create([
                'user_id' => $user->id,
                'status_verifikasi' => 'menunggu',
            ]);
        }

        ActivityLog::record('Tambah Pengguna', "Menambahkan pengguna {$user->name} ({$user->role})", User::class, $user->id);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:20',
            'role' => 'required|in:admin,orang_tua,pengasuh',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        if ($user->id === auth()->id() && $request->role !== 'admin') {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah peran akun Admin Anda sendiri.');
        }

        $data = $request->only(['name', 'email', 'phone', 'role']);
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($user->role === 'pengasuh' && !$user->caregiverProfile) {
            CaregiverProfile::create([
                'user_id' => $user->id,
                'status_verifikasi' => 'menunggu',
            ]);
        }

        ActivityLog::record('Edit Pengguna', "Memperbarui data pengguna {$user->name} ({$user->role})", User::class, $user->id);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri!');
        }
        $name = $user->name;
        $user->delete();
        ActivityLog::record('Hapus Pengguna', "Menghapus akun pengguna {$name}", User::class, (int) $id);
        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
