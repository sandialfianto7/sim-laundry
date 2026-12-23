<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::latest();

        if ($q = $this->stringFilter($request, 'q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($role = $this->stringFilter($request, 'role')) {
            $query->where('role', $role);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        AuditService::log(
            'staf_dibuat',
            $user,
            "Menambahkan akun {$user->name} ({$user->role})",
            null,
            ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_aktif' => $user->is_aktif]
        );

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $newRole = $request->role;
        $newAktif = $request->has('is_aktif') ? $request->boolean('is_aktif') : $user->is_aktif;

        if ($this->isSelfRoleOrStatusChange($user, $newRole, $newAktif)) {
            $msg = 'Anda tidak dapat mengubah peran atau status akun sendiri.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

        if ($this->wouldLeaveZeroActiveAdmin($user, $newRole, $newAktif)) {
            $msg = 'Tidak dapat menonaktifkan atau mengubah peran satu-satunya Admin aktif.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_aktif' => $user->is_aktif,
        ];

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $newRole,
            'is_aktif' => $newAktif,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        AuditService::log(
            'staf_diubah',
            $user,
            "Memperbarui akun {$user->name}",
            $before,
            ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_aktif' => $user->is_aktif]
        );

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $targetStatus = ! $user->is_aktif;

        if ($this->isSelfRoleOrStatusChange($user, $user->role, $targetStatus)) {
            $msg = 'Anda tidak dapat mengubah status akun sendiri.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        if ($this->wouldLeaveZeroActiveAdmin($user, $user->role, $targetStatus)) {
            $msg = 'Tidak dapat menonaktifkan satu-satunya akun Admin aktif.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $before = ['is_aktif' => $user->is_aktif];
        $user->update(['is_aktif' => $targetStatus]);

        AuditService::log(
            'staf_status_diubah',
            $user,
            ($targetStatus ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$user->name}",
            $before,
            ['is_aktif' => $user->is_aktif]
        );

        if ($request->expectsJson()) {
            return response()->json(['is_aktif' => $user->is_aktif], 200);
        }

        return back()->with('success', 'Status akun pengguna berhasil diperbarui.');
    }

    private function isSelfRoleOrStatusChange(User $user, string $newRole, bool $newAktif): bool
    {
        return $user->is(auth()->user())
            && ($newRole !== $user->role || $newAktif !== $user->is_aktif);
    }

    private function wouldLeaveZeroActiveAdmin(User $user, string $newRole, bool $newAktif): bool
    {
        if (! $user->isAdmin() || ! $user->is_aktif) {
            return false;
        }

        if ($newRole === 'admin' && $newAktif) {
            return false;
        }

        return User::where('role', 'admin')->where('is_aktif', true)->count() <= 1;
    }
}
