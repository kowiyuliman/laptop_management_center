<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Search by name or email
        if ($search = $request->input('search')) {
            $likeOp = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('name', $likeOp, "%{$search}%")
                  ->orWhere('email', $likeOp, "%{$search}%");
            });
        }

        // Filter by role
        if ($role = $request->input('role')) {
            if (in_array($role, ['super_admin', 'it_admin', 'auditor'])) {
                $query->where('role', $role);
            }
        }

        // Filter by active status
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Order by latest
        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $stats = [
            'total' => User::count(),
            'super_admin' => User::where('role', 'super_admin')->count(),
            'it_admin' => User::where('role', 'it_admin')->count(),
            'auditor' => User::where('role', 'auditor')->count(),
            'active' => User::where('is_active', true)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];

        $roles = [
            [
                'value' => 'super_admin',
                'label' => 'Super Administrator',
                'description' => 'Akses penuh ke semua modul, perangkat, deployment, dan konfigurasi sistem.',
            ],
            [
                'value' => 'it_admin',
                'label' => 'IT Operations Admin',
                'description' => 'Dapat mengelola perangkat, deployment wallpaper, profil daya, dan reset sandi laptop.',
            ],
            [
                'value' => 'auditor',
                'label' => 'IT Security Auditor',
                'description' => 'Akses read-only untuk audit log, laporan kepatuhan, dan status perangkat.',
            ],
        ];

        return Inertia::render('Users/Index', [
            'users' => $users,
            'stats' => $stats,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role', 'status']),
        ]);
    }

    public function store(Request $request, AuditService $auditService)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:super_admin,it_admin,auditor'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar oleh pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran pengguna yang dipilih tidak valid.',
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $auditService->log(
            action: 'user.created',
            entityType: 'User',
            entityId: $user->id,
            metadata: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
            ],
            userId: Auth::id()
        );

        return redirect()->route('users.index')
            ->with('success', "Pengguna '{$user->name}' berhasil ditambahkan ke dalam sistem.");
    }

    public function update(Request $request, $id, AuditService $auditService)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:super_admin,it_admin,auditor'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan oleh pengguna lain.',
            'password.min' => 'Kata sandi baru minimal harus 8 karakter.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran pengguna yang dipilih tidak valid.',
        ]);

        $newIsActive = $request->boolean('is_active', true);
        $newRole = $data['role'];

        // Safety: Prevent self-deactivation
        if ($user->id === Auth::id() && !$newIsActive) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        // Safety: Ensure at least one active Super Admin exists in system
        if ($user->role === 'super_admin' && ($newRole !== 'super_admin' || !$newIsActive)) {
            $otherActiveSuperAdmins = User::where('role', 'super_admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return back()->with('error', 'Tidak dapat mengubah role atau menonaktifkan Super Administrator terakhir pada sistem.');
            }
        }

        $user->name = trim($data['name']);
        $user->email = strtolower(trim($data['email']));
        $user->role = $newRole;
        $user->is_active = $newIsActive;

        $passwordUpdated = false;
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $passwordUpdated = true;
        }

        $user->save();

        $auditService->log(
            action: 'user.updated',
            entityType: 'User',
            entityId: $user->id,
            metadata: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'password_updated' => $passwordUpdated,
            ],
            userId: Auth::id()
        );

        return redirect()->route('users.index')
            ->with('success', "Data pengguna '{$user->name}' berhasil diperbarui.");
    }

    public function destroy(Request $request, $id, AuditService $auditService)
    {
        $user = User::findOrFail($id);

        // Safety 1: Cannot delete own account
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        // Safety 2: Cannot delete the last super admin
        if ($user->role === 'super_admin') {
            $otherActiveSuperAdmins = User::where('role', 'super_admin')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return back()->with('error', 'Tidak dapat menghapus Super Administrator terakhir pada sistem.');
            }
        }

        $deletedName = $user->name;
        $deletedId = $user->id;

        $user->delete();

        $auditService->log(
            action: 'user.deleted',
            entityType: 'User',
            entityId: $deletedId,
            metadata: [
                'name' => $deletedName,
                'email' => $user->email,
                'role' => $user->role,
            ],
            userId: Auth::id()
        );

        return redirect()->route('users.index')
            ->with('success', "Pengguna '{$deletedName}' berhasil dihapus dari sistem.");
    }
}

