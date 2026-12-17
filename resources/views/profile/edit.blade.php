@extends('layouts.app')

@section('title', 'Profile')

@section('navbar-title')
    Kelola Profile
@endsection

@section('content')
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6">

        {{-- Header --}}
        <div>
            <h3 class="text-2xl font-bold text-gray-800">
                Profil Saya
            </h3>
        </div>

        {{-- Notifikasi berhasil --}}
        @if (session('status') === 'profile-updated')
            <div class="rounded-lg border border-green-200 bg-green-50
                    px-4 py-3 text-sm text-green-700">
                Profil berhasil diperbarui.
            </div>
        @endif

        {{-- Notifikasi validasi --}}
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50
                    px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">
                    Terdapat kesalahan pada input Anda:
                </p>

                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Informasi akun --}}
        <div class="overflow-hidden rounded-xl border border-gray-200
                bg-white shadow-sm">

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5 p-6">

                @csrf
                @method('PATCH')

                {{-- Nama --}}
                <div>
                    <label for="name"
                        class="mb-2 block text-sm font-medium
                              text-gray-700">
                        Nama Lengkap
                    </label>

                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                        maxlength="255" autocomplete="name"
                        class="w-full rounded-lg border border-gray-300
                           px-4 py-2.5 text-sm
                           focus:border-green-600
                           focus:outline-none focus:ring-2
                           focus:ring-green-100
                           @error('name') border-red-500 @enderror">

                    @error('name')
                        <p class="mt-1 text-sm text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label for="email"
                        class="mb-2 block text-sm font-medium
                              text-gray-700">
                        Alamat Email
                    </label>

                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                        maxlength="255" autocomplete="email"
                        class="w-full rounded-lg border border-gray-300
                           px-4 py-2.5 text-sm
                           focus:border-green-600
                           focus:outline-none focus:ring-2
                           focus:ring-green-100
                           @error('email') border-red-500 @enderror">

                    @error('email')
                        <p class="mt-1 text-sm text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Password Baru --}}
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Baru
                    </label>

                    <div class="relative">
                        <input type="password" id="password" name="password" minlength="8" maxlength="255"
                            autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah password"
                            class="w-full rounded-lg border border-gray-300
            px-4 py-2.5 pr-12 text-sm
            focus:border-green-600 focus:outline-none
            focus:ring-2 focus:ring-green-100
            @error('password') border-red-500 @enderror">

                        <button type="button" onclick="togglePassword('password', 'icon-password')"
                            class="absolute right-0 top-0 bottom-0 flex items-center justify-center px-4 text-gray-500 hover:text-green-600">
                            <svg id="icon-password" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7S2.25 12 2.25 12z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>

                    <p class="mt-2 text-xs text-gray-500">Ketentuan password:</p>
                    <ul class="mt-1 space-y-1 text-xs text-gray-500">
                        <li>• Minimal 8 karakter</li>
                        <li>• Mengandung huruf besar dan huruf kecil</li>
                        <li>• Mengandung minimal satu simbol (@, #, $, !, dll.)</li>
                    </ul>

                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                {{-- Password Strength Indicator --}}
                <div id="password-strength-container" class="mt-3 hidden">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-gray-600">
                            Kekuatan Password
                        </span>
                        <span id="password-strength-text" class="text-xs font-semibold">
                        </span>
                    </div>

                    <div class="flex gap-1.5">
                        <div id="strength-bar-1" class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all"></div>
                        <div id="strength-bar-2" class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all"></div>
                        <div id="strength-bar-3" class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all"></div>
                        <div id="strength-bar-4" class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all"></div>
                    </div>
                </div>

                {{-- Konfirmasi Password Baru --}}
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium text-gray-700">
                        Konfirmasi Password Baru
                    </label>

                    <div class="relative">
                        <input type="password" id="password_confirmation" name="password_confirmation" minlength="8"
                            maxlength="255" autocomplete="new-password" placeholder="Ulangi password baru"
                            class="w-full rounded-lg border border-gray-300
            px-4 py-2.5 pr-12 text-sm
            focus:border-green-600 focus:outline-none
            focus:ring-2 focus:ring-green-100">

                        <button type="button"
                            onclick="togglePassword('password_confirmation', 'icon-password-confirmation')"
                            class="absolute right-0 top-0 bottom-0 flex items-center justify-center px-4 text-gray-500 hover:text-green-600">
                            <svg id="icon-password-confirmation" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7S2.25 12 2.25 12z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>
                </div>


                {{-- Informasi role --}}
                @if ($user->role)
                    <div>
                        <label class="mb-2 block text-sm font-medium
                                  text-gray-700">
                            Role Pengguna
                        </label>

                        <input type="text" value="{{ $user->role->name ?? ($user->role->nama ?? '-') }}" readonly
                            class="w-full rounded-lg border border-gray-200
                               bg-gray-100 px-4 py-2.5 text-sm
                               text-gray-600">
                        <p class="mt-1 text-xs text-gray-500">
                            Role tidak dapat diubah melalui halaman profil.
                        </p>
                    </div>
                @endif

                {{-- Tombol --}}
                <div class="flex flex-wrap justify-end gap-3
                        border-t border-gray-100 pt-5">

                    <a href="{{ url()->previous() }}"
                        class="rounded-lg border border-gray-300
                          px-5 py-2.5 text-sm font-medium
                          text-gray-700 hover:bg-gray-50">
                        Batal
                    </a>

                    <button type="submit"
                        class="rounded-lg bg-[#15803D] px-5 py-2 
                        text-white hover:bg-[#166534]">
                        Simpan Perubahan
                    </button>

                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            input.type = input.type === 'password' ? 'text' : 'password';

            if (input.type === 'text') {
                icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3 3l18 18M10.58 10.59a2 2 0 002.83 2.83M9.88 5.08A10.94 10.94 0 0112 4.75c6.25 0 9.75 7.25 9.75 7.25a16.7 16.7 0 01-3.1 3.95M6.1 6.1C3.6 7.7 2.25 12 2.25 12s3.5 7.25 9.75 7.25c1.3 0 2.45-.3 3.45-.8" />
            `;
            } else {
                icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7S2.25 12 2.25 12z" />
                <circle cx="12" cy="12" r="3" />
            `;
            }
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');

            const strengthContainer = document.getElementById('password-strength-container');
            const strengthText = document.getElementById('password-strength-text');

            const bars = [
                document.getElementById('strength-bar-1'),
                document.getElementById('strength-bar-2'),
                document.getElementById('strength-bar-3'),
                document.getElementById('strength-bar-4')
            ];

            const colors = {
                weak: {
                    bar: 'bg-red-500',
                    text: 'text-red-600',
                    label: 'Weak'
                },
                medium: {
                    bar: 'bg-yellow-500',
                    text: 'text-yellow-600',
                    label: 'Medium'
                },
                strong: {
                    bar: 'bg-green-500',
                    text: 'text-green-600',
                    label: 'Strong'
                }
            };

            passwordInput.addEventListener('input', function() {
                const password = this.value;

                // Password kosong: sembunyikan indikator
                if (password.length === 0) {
                    strengthContainer.classList.add('hidden');
                    return;
                }

                strengthContainer.classList.remove('hidden');

                let score = 0;

                // Kriteria kekuatan password
                if (password.length >= 8) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++;
                if (/[^a-zA-Z0-9]/.test(password)) score++;

                let strength;

                if (score <= 2) {
                    strength = colors.weak;
                } else if (score <= 4) {
                    strength = colors.medium;
                } else {
                    strength = colors.strong;
                }

                // Tentukan jumlah bar yang aktif
                let activeBars = 1;

                if (score >= 3) activeBars = 2;
                if (score >= 4) activeBars = 3;
                if (score === 5) activeBars = 4;

                // Update warna bar
                bars.forEach((bar, index) => {
                    bar.className = 'h-1.5 flex-1 rounded-full transition-all';

                    if (index < activeBars) {
                        bar.classList.add(strength.bar);
                    } else {
                        bar.classList.add('bg-gray-200');
                    }
                });

                // Update teks status
                strengthText.textContent = strength.label;
                strengthText.className = 'text-xs font-semibold ' + strength.text;
            });
        });
    </script>
@endsection
