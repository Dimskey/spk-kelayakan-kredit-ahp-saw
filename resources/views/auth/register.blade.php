@extends('layouts.guest')

@section('title', 'Daftar Akun — SPK Kredit B2B (AHP & SAW)')

@section('content')
    <div x-data="{ showPassword: false, showConfirm: false }">
        <div class="text-center mb-7">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-950">Create an account</h1>
            <p class="mt-2 text-xs text-zinc-500 leading-relaxed">
                Buat akun analis untuk mengakses dashboard <strong class="text-zinc-800 font-semibold">SPK Kredit B2B</strong>.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-4 py-2.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-900 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="sr-only">Nama Lengkap</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Nama Lengkap"
                       class="w-full px-5 py-3 text-sm bg-white border border-zinc-300 rounded-full placeholder:text-zinc-400 focus:outline-none focus:border-zinc-950 transition-colors">
            </div>

            <div>
                <label for="email" class="sr-only">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="email"
                       placeholder="Email"
                       class="w-full px-5 py-3 text-sm bg-white border border-zinc-300 rounded-full placeholder:text-zinc-400 focus:outline-none focus:border-zinc-950 transition-colors">
            </div>

            <div class="relative">
                <label for="password" class="sr-only">Password</label>
                <input id="password"
                       :type="showPassword ? 'text' : 'password'"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="Password (min. 8 karakter)"
                       class="w-full pl-5 pr-12 py-3 text-sm bg-white border border-zinc-300 rounded-full placeholder:text-zinc-400 focus:outline-none focus:border-zinc-950 transition-colors">
                <button type="button"
                        x-on:click="showPassword = !showPassword"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-800 cursor-pointer">
                    <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                    <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>

            <div class="relative">
                <label for="password_confirmation" class="sr-only">Konfirmasi Password</label>
                <input id="password_confirmation"
                       :type="showConfirm ? 'text' : 'password'"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="Konfirmasi Password"
                       class="w-full pl-5 pr-12 py-3 text-sm bg-white border border-zinc-300 rounded-full placeholder:text-zinc-400 focus:outline-none focus:border-zinc-950 transition-colors">
                <button type="button"
                        x-on:click="showConfirm = !showConfirm"
                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-800 cursor-pointer">
                    <svg x-show="!showConfirm" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                    <svg x-show="showConfirm" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>

            <button type="submit"
                    class="w-full mt-2 py-3 px-6 rounded-full bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-colors cursor-pointer">
                Register
            </button>
        </form>

        <p class="mt-7 text-center text-xs text-zinc-600">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Login here</a>
        </p>
    </div>
@endsection
