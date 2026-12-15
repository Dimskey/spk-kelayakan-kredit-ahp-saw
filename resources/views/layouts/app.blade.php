<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'SPK Kredit B2B (AHP-SAW)'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=blue-1">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=blue-1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased selection:bg-blue-700 selection:text-white">
    <div x-data="appShell()"
         x-on:keydown.escape.window="mobileSidebarOpen = false"
         class="min-h-screen flex">

        {{-- Mobile Backdrop --}}
        <div x-show="mobileSidebarOpen"
             x-cloak
             x-transition.opacity
             x-on:click="mobileSidebarOpen = false"
             class="fixed inset-0 z-40 bg-slate-900/35 backdrop-blur-xs lg:hidden"
             aria-hidden="true"></div>

        {{-- LEFT SIDEBAR PANEL (Clean Minimalist Corporate) --}}
        <aside :class="[
                    mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-64'
               ]"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-white text-slate-900 border-r border-slate-200 flex flex-col shrink-0 transition-all duration-200 lg:sticky lg:top-0 lg:h-screen">

            {{-- Sidebar Header / Brand Logo --}}
            <div class="h-16 px-4 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('spk.dashboard') }}"
                   x-on:click="mobileSidebarOpen = false"
                   class="min-w-0 flex items-center"
                   :class="sidebarCollapsed ? 'lg:mx-auto' : ''">
                    <x-brand-logo wordmarkClass="transition-opacity" />
                </a>

                {{-- Hide wordmark cleanly on collapsed desktop --}}
                <style>
                    @media (min-width: 1024px) {
                        aside.lg\:w-\[72px\] [data-brand-wordmark] {
                            display: none;
                        }
                    }
                </style>

                <button type="button"
                        x-on:click="mobileSidebarOpen = false"
                        aria-label="Tutup menu navigasi"
                        class="lg:hidden p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Sidebar Navigation --}}
            <nav aria-label="Menu Utama SPK" class="flex-1 overflow-y-auto px-3 py-5 space-y-1.5">
                <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                     :class="sidebarCollapsed ? 'lg:hidden' : ''">
                    Navigasi Utama
                </div>

                {{-- Dashboard / Ringkasan & Peringkat --}}
                <a href="{{ route('spk.dashboard') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="Ringkasan & Peringkat Pelanggan"
                   class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('spk.dashboard') ? 'bg-blue-50 text-blue-800 font-semibold shadow-2xs ring-1 ring-inset ring-blue-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.dashboard'))
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-blue-600"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('spk.dashboard') ? 'text-blue-700' : 'text-slate-400 group-hover:text-slate-700' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <div class="truncate">Ringkasan &amp; Peringkat</div>
                        <div class="text-[11px] font-normal {{ request()->routeIs('spk.dashboard') ? 'text-blue-600/80' : 'text-slate-400' }} truncate">
                            Evaluasi &amp; daftar pelanggan
                        </div>
                    </div>
                </a>

                {{-- Bobot Kriteria (AHP) --}}
                <a href="{{ route('spk.ahp.inspector') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="Pembobotan Kriteria (AHP)"
                   class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('spk.ahp.*') ? 'bg-blue-50 text-blue-800 font-semibold shadow-2xs ring-1 ring-inset ring-blue-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.ahp.*'))
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-blue-600"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('spk.ahp.*') ? 'text-blue-700' : 'text-slate-400 group-hover:text-slate-700' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                    </svg>
                    <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <div class="truncate">Bobot Kriteria (AHP)</div>
                        <div class="text-[11px] font-normal {{ request()->routeIs('spk.ahp.*') ? 'text-blue-600/80' : 'text-slate-400' }} truncate">
                            Atur prioritas penilaian
                        </div>
                    </div>
                </a>

                {{-- Simulasi Kredit (What-If) --}}
                <a href="{{ route('spk.whatif') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="Simulasi Kredit (What-If)"
                   class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('spk.whatif*') ? 'bg-blue-50 text-blue-800 font-semibold shadow-2xs ring-1 ring-inset ring-blue-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.whatif*'))
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-blue-600"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('spk.whatif*') ? 'text-blue-700' : 'text-slate-400 group-hover:text-slate-700' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                    </svg>
                    <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <div class="truncate">Simulasi Skenario</div>
                        <div class="text-[11px] font-normal {{ request()->routeIs('spk.whatif*') ? 'text-blue-600/80' : 'text-slate-400' }} truncate">
                            Uji perubahan tanpa ubah data
                        </div>
                    </div>
                </a>

                {{-- Master & Konfigurasi (Admin Only) --}}
                @if (auth()->check() && auth()->user()->isAdmin())
                    <div class="pt-3 mt-3 border-t border-slate-100" :class="sidebarCollapsed ? 'lg:pt-2 lg:mt-2' : ''">
                        <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                             :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            Pengaturan Admin
                        </div>
                    </div>

                    <a href="{{ route('spk.master.index') }}"
                       x-on:click="mobileSidebarOpen = false"
                       title="Master & Konfigurasi SPK"
                       class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('spk.master.*') ? 'bg-blue-50 text-blue-800 font-semibold shadow-2xs ring-1 ring-inset ring-blue-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                       :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                        @if (request()->routeIs('spk.master.*'))
                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-blue-600"></span>
                        @endif
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('spk.master.*') ? 'text-blue-700' : 'text-slate-400 group-hover:text-slate-700' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <div class="truncate">Master &amp; Konfigurasi</div>
                            <div class="text-[11px] font-normal {{ request()->routeIs('spk.master.*') ? 'text-blue-600/80' : 'text-slate-400' }} truncate">
                                Kriteria, batas nilai, pelanggan, user
                            </div>
                        </div>
                    </a>

                    {{-- Sub-links under Master (visible when expanded) --}}
                    <div id="sidebar-master-sublinks"
                         class="pl-9 pr-2 pt-0.5 space-y-0.5 text-xs"
                         :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}"
                           x-on:click="mobileSidebarOpen = false; if (window.location.pathname === '/master' && !$event.metaKey && !$event.ctrlKey && !$event.shiftKey) { $event.preventDefault(); window.dispatchEvent(new CustomEvent('master-navigate', { detail: { url: $el.href } })); }"
                           class="block px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('spk.master.*') && request('tab', 'criteria') === 'criteria' ? 'text-blue-800 font-semibold bg-blue-50/70' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                            Kriteria Penilaian
                        </a>
                        <a href="{{ route('spk.master.index', ['tab' => 'thresholds']) }}"
                           x-on:click="mobileSidebarOpen = false; if (window.location.pathname === '/master' && !$event.metaKey && !$event.ctrlKey && !$event.shiftKey) { $event.preventDefault(); window.dispatchEvent(new CustomEvent('master-navigate', { detail: { url: $el.href } })); }"
                           class="block px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('spk.master.*') && request('tab') === 'thresholds' ? 'text-blue-800 font-semibold bg-blue-50/70' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                            Batas Nilai Tempo (ToP)
                        </a>
                        <a href="{{ route('spk.master.index', ['tab' => 'customers']) }}"
                           x-on:click="mobileSidebarOpen = false; if (window.location.pathname === '/master' && !$event.metaKey && !$event.ctrlKey && !$event.shiftKey) { $event.preventDefault(); window.dispatchEvent(new CustomEvent('master-navigate', { detail: { url: $el.href } })); }"
                           class="block px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('spk.master.*') && request('tab') === 'customers' ? 'text-blue-800 font-semibold bg-blue-50/70' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                            Data Pelanggan
                        </a>
                        <a href="{{ route('spk.master.index', ['tab' => 'users']) }}"
                           x-on:click="mobileSidebarOpen = false; if (window.location.pathname === '/master' && !$event.metaKey && !$event.ctrlKey && !$event.shiftKey) { $event.preventDefault(); window.dispatchEvent(new CustomEvent('master-navigate', { detail: { url: $el.href } })); }"
                           class="block px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('spk.master.*') && request('tab') === 'users' ? 'text-blue-800 font-semibold bg-blue-50/70' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                            Master User
                        </a>
                    </div>
                @endif
            </nav>

            {{-- Sidebar Footer: Active Analyst & Logout --}}
            @auth
                @php
                    $userName = auth()->user()->name ?? 'Analis';
                    $initials = collect(preg_split('/\s+/', trim($userName)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('') ?: 'A';
                @endphp
                <div class="mt-auto border-t border-slate-200 p-3.5 bg-slate-50/70 space-y-3 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0"
                         :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                        <span class="w-9 h-9 rounded-full bg-blue-700 text-white text-xs font-semibold inline-flex items-center justify-center shrink-0 shadow-2xs"
                              title="{{ $userName }} ({{ auth()->user()->email }})">
                            {{ $initials }}
                        </span>
                        <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-slate-900 truncate">{{ $userName }}</span>
                                <span class="px-1.5 py-0.5 text-[10px] font-semibold uppercase rounded-md border shrink-0 {{ auth()->user()->isAdmin() ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    {{ auth()->user()->roleLabel() }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Keluar dari akun"
                                class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition-colors cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Keluar</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- MAIN WORKSPACE --}}
        <div class="flex-1 min-w-0 overflow-x-hidden flex flex-col">
            {{-- Clean Sticky Top Bar --}}
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Mobile Hamburger --}}
                    <button type="button"
                            x-on:click="mobileSidebarOpen = true"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden p-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    {{-- Mobile Compact Brand --}}
                    <a href="{{ route('spk.dashboard') }}" class="lg:hidden shrink-0">
                        <x-brand-logo :compact="true" size="sm" />
                    </a>

                    {{-- Desktop Sidebar Toggle --}}
                    <button type="button"
                            x-on:click="toggleSidebar()"
                            :title="sidebarCollapsed ? 'Perluas menu samping' : 'Perkecil menu samping'"
                            aria-label="Toggle panel navigasi kiri"
                            class="hidden lg:inline-flex p-2 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM9 4v16" />
                        </svg>
                    </button>

                    <div id="app-header-status" class="contents">
                        @yield('header_status')
                    </div>
                </div>

                <div id="app-nav-actions" class="flex items-center gap-2.5 shrink-0">
                    @yield('nav_actions')
                </div>
            </header>

            <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function appShell() {
            return {
                mobileSidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('spk_sidebar_collapsed') === '1',

                toggleSidebar() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('spk_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
                },
            };
        }
    </script>
</body>
</html>
