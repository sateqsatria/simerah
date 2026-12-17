<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

use App\Models\Direktorat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(): View
    {
        // Paginasi 6 baris agar muat presisi 1 viewport tanpa memicu scrollbar browser luar
        $users = User::with(['role', 'direktorat'])
            ->latest('id')
            ->paginate(8);

        $roles = Role::orderBy('id', 'asc')->get();
        $direktorats = Direktorat::orderBy('nama', 'asc')->get();

        return view('users.index', compact('users', 'roles', 'direktorats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role_id'       => ['required', 'exists:roles,id'],
            'direktorat_id' => ['nullable', 'exists:direktorats,id'],
            'password'      => ['required', 'confirmed', Password::defaults()],
        ], [
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
        ]);

        User::create([
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'role_id'       => $validated['role_id'],
            'direktorat_id' => $validated['direktorat_id'] ?? null,
            'password'      => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            // Verifikasi langsung ke hash password user yang sedang login
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.different'                => 'Kata sandi baru harus berbeda dari kata sandi lama.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }

    public function destroy(User $user): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if ($currentUser->getKey() === $user->getKey()) {
            return redirect()->back()
                ->with('error', 'Tindakan ditolak: Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
