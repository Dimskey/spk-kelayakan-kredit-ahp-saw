@extends('layouts.guest')

@section('title', 'Daftar Akun — SPK Kredit B2B (AHP & SAW)')

@section('content')
    <div x-data="{ showPassword: false, showConfirm: false }">
        <div class="mb-6">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Registrasi Analis</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink">Buat Akun Analis</h1>
            <p class="mt-1.5 text-xs text-muted leading-relaxed">
                Daftarkan akun baru untuk mengakses dashboard dan inspeksi bobot <strong class="text-ink font-semibold">AHP–SAW</strong>.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-3 py-2.5 rounded-sm border border-rose-300 bg-rose-50 text-rose-900 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-medium text-ink mb-1.5">Nama Lengkap</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Masukkan nama lengkap"
                       class="w-full px-3 py-2 text-sm bg-canvas border border-hairline rounded-sm text-ink placeholder:text-zinc-400 focus:bg-surface focus:outline-none focus:border-zinc-950 transition-colors">
                @error('name')
                    <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-ink mb-1.5">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="email"
                       placeholder="nama@perusahaan.co.id"
                       class="w-full px-3 py-2 text-sm bg-canvas border border-hairline rounded-sm text-ink placeholder:text-zinc-400 focus:bg-surface focus:outline-none focus:border-zinc-950 transition-colors">
                @error('email')
                    <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-ink mb-1.5">Kata Sandi <span class="text-muted font-normal">(min. 8 karakter)</span></label>
                <div class="relative">
                    <input id="password"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           required
                           autocomplete="new-password"
                           placeholder="Minimal 8 karakter"
                           class="w-full pl-3 pr-10 py-2 text-sm bg-canvas border border-hairline rounded-sm text-ink placeholder:text-zinc-400 focus:bg-surface focus:outline-none focus:border-zinc-950 transition-colors">
                    <button type="button"
                            x-on:click="showPassword = !showPassword"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-zinc-400 hover:text-zinc-800 cursor-pointer">
                        <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                        <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-ink mb-1.5">Konfirmasi Kata Sandi</label>
                <div class="relative">
                    <input id="password_confirmation"
                           :type="showConfirm ? 'text' : 'password'"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           placeholder="Ulangi kata sandi"
                           class="w-full pl-3 pr-10 py-2 text-sm bg-canvas border border-hairline rounded-sm text-ink placeholder:text-zinc-400 focus:bg-surface focus:outline-none focus:border-zinc-950 transition-colors">
                    <button type="button"
                            x-on:click="showConfirm = !showConfirm"
                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-zinc-400 hover:text-zinc-800 cursor-pointer">
                        <svg x-show="!showConfirm" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                        <svg x-show="showConfirm" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full mt-1 py-2.5 px-4 rounded-sm bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-colors cursor-pointer">
                Daftar Akun
            </button>
        </form>

        <p class="mt-6 pt-5 border-t border-hairline text-center text-xs text-muted">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Masuk di sini</a>
        </p>
    </div>
@endsection
