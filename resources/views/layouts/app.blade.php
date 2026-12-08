<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'SPK Kredit B2B (AHP-SAW)'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased selection:bg-zinc-900 selection:text-white">
    <div x-data="appShell()"
         x-on:keydown.escape.window="mobileSidebarOpen = false"
         class="min-h-screen flex">

        {{-- Mobile Backdrop --}}
        <div x-show="mobileSidebarOpen"
             x-cloak
             x-transition.opacity
             x-on:click="mobileSidebarOpen = false"
             class="fixed inset-0 z-40 bg-zinc-950/30 lg:hidden"
             aria-hidden="true"></div>

        {{-- LEFT SIDEBAR PANEL (Botanical Sage Theme) --}}
        <aside :class="[
                    mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-64'
               ]"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-sidebar-bg text-sidebar-ink border-r border-sidebar-border flex flex-col shrink-0 transition-all duration-200 lg:sticky lg:top-0 lg:h-screen">

            {{-- Sidebar Header / Brand Logo --}}
            <div class="h-13 px-3.5 border-b border-sidebar-border flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('spk.dashboard') }}"
                   x-on:click="mobileSidebarOpen = false"
                   class="min-w-0 flex items-center"
                   :class="sidebarCollapsed ? 'lg:mx-auto' : ''">
                    <x-brand-logo wordmarkClass="transition-opacity" />
                </a>

                {{-- Hide wordmark cleanly on collapsed desktop without duplicating DOM --}}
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
                        class="lg:hidden p-1.5 rounded-sm text-sidebar-muted hover:text-sidebar-ink hover:bg-sidebar-hover cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Sidebar Navigation --}}
            <nav aria-label="Menu Utama SPK" class="flex-1 overflow-y-auto px-2.5 py-4 space-y-1">
                <div class="px-2.5 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sidebar-muted"
                     :class="sidebarCollapsed ? 'lg:hidden' : ''">
                    Menu Utama
                </div>

                {{-- 01 Portfolio & Drilldown --}}
                <a href="{{ route('spk.dashboard') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="01 Portfolio & Drilldown Matrix"
                   class="group relative flex items-center gap-2.5 px-2.5 py-2 rounded-sm text-xs transition-colors border {{ request()->routeIs('spk.dashboard') ? 'bg-sidebar-active border-[#9dc9a6] text-[#08261a] font-semibold' : 'border-transparent text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.dashboard'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-xs bg-[#0F4C3A]"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18M3 10.5h18M3 16.5h18M9 4.5v15M15 10.5v9" />
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <span class="font-mono-tabular text-[11px] opacity-75 mr-1">01</span>Portfolio &amp; Drilldown
                    </span>
                </a>

                {{-- 02 AHP Calculation Inspector --}}
                <a href="{{ route('spk.ahp.inspector') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="02 AHP Calculation Inspector"
                   class="group relative flex items-center gap-2.5 px-2.5 py-2 rounded-sm text-xs transition-colors border {{ request()->routeIs('spk.ahp.*') ? 'bg-sidebar-active border-[#9dc9a6] text-[#08261a] font-semibold' : 'border-transparent text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.ahp.*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-xs bg-[#0F4C3A]"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h10M4 17h16M18 10v4M16 12h4" />
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <span class="font-mono-tabular text-[11px] opacity-75 mr-1">02</span>AHP Inspector
                    </span>
                </a>

                {{-- 03 Master & Konfigurasi (Admin Only) --}}
                @if (auth()->check() && auth()->user()->isAdmin())
                    <a href="{{ route('spk.master.index') }}"
                       x-on:click="mobileSidebarOpen = false"
                       title="03 Master & Konfigurasi SPK"
                       class="group relative flex items-center gap-2.5 px-2.5 py-2 rounded-sm text-xs transition-colors border {{ request()->routeIs('spk.master.*') ? 'bg-sidebar-active border-[#9dc9a6] text-[#08261a] font-semibold' : 'border-transparent text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink font-medium' }}"
                       :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                        @if (request()->routeIs('spk.master.*'))
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-xs bg-[#0F4C3A]"></span>
                        @endif
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4.5-8 4.5-8-4.5L12 3zM4 12l8 4.5 8-4.5M4 16.5L12 21l8-4.5" />
                        </svg>
                        <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <span class="font-mono-tabular text-[11px] opacity-75 mr-1">03</span>Master &amp; Konfigurasi
                        </span>
                    </a>

                    {{-- Sub-links under Master (visible when expanded) --}}
                    <div class="pl-7 pr-2 pt-1 space-y-0.5 text-[11px]"
                         :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <a href="{{ route('spk.master.index', ['tab' => 'criteria']) }}"
                           x-on:click="mobileSidebarOpen = false"
                           class="block px-2 py-1 rounded-xs transition-colors {{ request()->routeIs('spk.master.*') && request('tab', 'criteria') === 'criteria' ? 'text-[#08261a] font-semibold bg-sidebar-hover' : 'text-sidebar-muted hover:text-sidebar-ink hover:bg-sidebar-hover/60' }}">
                            Kriteria Fleksibel
                        </a>
                        <a href="{{ route('spk.master.index', ['tab' => 'thresholds']) }}"
                           x-on:click="mobileSidebarOpen = false"
                           class="block px-2 py-1 rounded-xs transition-colors {{ request()->routeIs('spk.master.*') && request('tab') === 'thresholds' ? 'text-[#08261a] font-semibold bg-sidebar-hover' : 'text-sidebar-muted hover:text-sidebar-ink hover:bg-sidebar-hover/60' }}">
                            Threshold ToP
                        </a>
                        <a href="{{ route('spk.master.index', ['tab' => 'customers']) }}"
                           x-on:click="mobileSidebarOpen = false"
                           class="block px-2 py-1 rounded-xs transition-colors {{ request()->routeIs('spk.master.*') && request('tab') === 'customers' ? 'text-[#08261a] font-semibold bg-sidebar-hover' : 'text-sidebar-muted hover:text-sidebar-ink hover:bg-sidebar-hover/60' }}">
                            Master Pelanggan
                        </a>
                    </div>
                @endif

                {{-- 04 What-If Analysis --}}
                <a href="{{ route('spk.whatif') }}"
                   x-on:click="mobileSidebarOpen = false"
                   title="04 Simulasi What-If Analysis"
                   class="group relative flex items-center gap-2.5 px-2.5 py-2 rounded-sm text-xs transition-colors border {{ request()->routeIs('spk.whatif*') ? 'bg-sidebar-active border-[#9dc9a6] text-[#08261a] font-semibold' : 'border-transparent text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink font-medium' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    @if (request()->routeIs('spk.whatif*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-xs bg-[#0F4C3A]"></span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <span class="font-mono-tabular text-[11px] opacity-75 mr-1">04</span>What-If Analysis
                    </span>
                </a>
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
                <div class="mt-auto border-t border-sidebar-border p-3 space-y-2.5 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0"
                         :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                        <span class="w-8 h-8 rounded-full bg-[#0F4C3A] text-[#d1fae5] text-[11px] font-mono-tabular font-semibold inline-flex items-center justify-center shrink-0"
                              title="{{ $userName }} ({{ auth()->user()->email }})">
                            {{ $initials }}
                        </span>
                        <div class="min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-sidebar-ink truncate">{{ $userName }}</span>
                                <span class="px-1.5 py-0.5 text-[9px] font-mono-tabular uppercase rounded-xs border shrink-0 {{ auth()->user()->isAdmin() ? 'bg-[#0F4C3A] text-[#d1fae5] border-[#0F4C3A]' : 'bg-sky-50 text-sky-900 border-sky-300' }}">
                                    {{ auth()->user()->roleLabel() }}
                                </span>
                            </div>
                            <div class="text-[10px] font-mono-tabular text-sidebar-muted truncate">{{ auth()->user()->email }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Logout"
                                class="w-full flex items-center justify-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-sm border border-rose-300/80 bg-rose-50/90 text-rose-800 hover:bg-rose-100 hover:border-rose-400 transition-colors cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- MAIN WORKSPACE --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Slim Sticky Top Utility Bar --}}
            <header class="sticky top-0 z-30 h-13 bg-surface border-b border-hairline px-4 sm:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    {{-- Mobile Hamburger --}}
                    <button type="button"
                            x-on:click="mobileSidebarOpen = true"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden p-1.5 rounded-sm border border-hairline bg-canvas text-ink hover:bg-subtle cursor-pointer">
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
                            :title="sidebarCollapsed ? 'Perluas panel kiri' : 'Perkecil panel kiri'"
                            aria-label="Toggle panel navigasi kiri"
                            class="hidden lg:inline-flex p-1.5 rounded-sm border border-hairline bg-canvas text-muted hover:text-ink hover:bg-subtle transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM9 4v16" />
                        </svg>
                    </button>

                    @yield('header_status')
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @yield('nav_actions')
                </div>
            </header>

            <main class="flex-1 w-full max-w-[1480px] mx-auto px-4 sm:px-6 py-5">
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
