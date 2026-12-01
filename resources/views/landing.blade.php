<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>SPK Kredit B2B (AHP &amp; SAW) — Evaluasi Term of Payment Terukur</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased selection:bg-zinc-900 selection:text-white overflow-x-hidden">

    {{-- 1. STICKY NAVBAR (GLASS-PAPER) --}}
    <header x-data="{ scrolled: false, mobileOpen: false }"
            x-on:scroll.window="scrolled = window.scrollY > 16"
            :class="scrolled ? 'bg-surface/90 backdrop-blur-md border-b border-hairline shadow-2xs' : 'bg-canvas/80 backdrop-blur-xs border-b border-transparent'"
            class="sticky top-0 z-40 transition-all duration-200">
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 text-xs sm:text-sm font-semibold tracking-tight text-ink">
                <span class="inline-block w-2.5 h-2.5 bg-emerald-700 rounded-xs"></span>
                <span>SPK KREDIT B2B</span>
                <span class="text-zinc-300 select-none hidden sm:inline">/</span>
                <span class="font-mono-tabular text-muted font-medium hidden sm:inline">AHP &amp; SAW</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-xs font-medium text-muted">
                <a href="#metodologi" class="hover:text-ink transition-colors">Metodologi</a>
                <a href="#simulasi" class="hover:text-ink transition-colors">Simulasi Live</a>
                <a href="#fitur" class="hover:text-ink transition-colors">Fitur Utama</a>
                <a href="#audit" class="hover:text-ink transition-colors">Audit Risiko</a>
            </nav>

            <div class="hidden md:flex items-center gap-2.5">
                @auth
                    <a href="{{ route('spk.dashboard') }}"
                       class="px-4 py-2 rounded-sm bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-3.5 py-2 rounded-sm border border-hairline bg-surface text-ink text-xs font-semibold hover:bg-subtle transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 rounded-sm bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors">
                        Daftar Akun
                    </a>
                @endauth
            </div>

            <button type="button"
                    x-on:click="mobileOpen = !mobileOpen"
                    aria-label="Toggle Menu"
                    class="md:hidden p-2 rounded-sm border border-hairline bg-surface text-ink cursor-pointer">
                <svg x-show="!mobileOpen" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Mobile Drawer --}}
        <div x-show="mobileOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="md:hidden bg-surface border-b border-hairline px-4 py-4 space-y-3 text-xs">
            <div class="flex flex-col space-y-2.5 font-medium text-muted">
                <a href="#metodologi" x-on:click="mobileOpen = false" class="hover:text-ink py-1">Metodologi</a>
                <a href="#simulasi" x-on:click="mobileOpen = false" class="hover:text-ink py-1">Simulasi Live</a>
                <a href="#fitur" x-on:click="mobileOpen = false" class="hover:text-ink py-1">Fitur Utama</a>
                <a href="#audit" x-on:click="mobileOpen = false" class="hover:text-ink py-1">Audit Risiko</a>
            </div>
            <div class="pt-3 border-t border-hairline flex items-center gap-2">
                @auth
                    <a href="{{ route('spk.dashboard') }}" class="flex-1 text-center py-2.5 rounded-sm bg-zinc-950 text-white font-semibold">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex-1 text-center py-2.5 rounded-sm border border-hairline bg-canvas text-ink font-semibold">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="flex-1 text-center py-2.5 rounded-sm bg-zinc-950 text-white font-semibold">
                        Daftar Akun
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        {{-- 2. HERO SECTION: SPLIT EDITORIAL & INTERACTIVE VECTOR STAGE --}}
        <section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 pt-8 pb-14 lg:pt-12 lg:pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                {{-- Hero Left Copy --}}
                <div class="lg:col-span-6 space-y-6 reveal-up">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50/80 text-[11px] font-mono-tabular font-medium text-emerald-900">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-700"></span>
                        </span>
                        <span>AHP CR 0.0074 &middot; SISTEM TERKALIBRASI</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-[46px] font-bold tracking-tight text-ink leading-[1.12]">
                        Keputusan Kredit B2B yang
                        <span class="relative inline-block">
                            <span class="relative z-10">Terukur &amp; Transparan</span>
                            <span class="absolute left-0 bottom-1 w-full h-3 bg-[#b7e4bd]/80 -z-0 rounded-xs"></span>
                        </span>
                    </h1>

                    <p class="text-sm sm:text-base text-muted leading-relaxed max-w-xl">
                        Evaluasi kelayakan <strong class="text-ink font-semibold">Term of Payment</strong> (<span class="font-mono-tabular text-xs px-1.5 py-0.5 rounded-xs status-net30">NET_30</span>, <span class="font-mono-tabular text-xs px-1.5 py-0.5 rounded-xs status-net14">NET_14</span>, <span class="font-mono-tabular text-xs px-1.5 py-0.5 rounded-xs status-cbd">CBD</span>) menggunakan pembobotan <strong class="text-ink font-semibold">AHP</strong>, perankingan <strong class="text-ink font-semibold">SAW</strong>, dan audit legalitas otomatis untuk setiap entitas bisnis.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @auth
                            <a href="{{ route('spk.dashboard') }}"
                               class="px-5 py-3 rounded-sm bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-all hover:-translate-y-0.5 inline-flex items-center gap-2">
                                <span>Masuk ke Dashboard</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('register') }}"
                               class="px-5 py-3 rounded-sm bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-all hover:-translate-y-0.5 inline-flex items-center gap-2">
                                <span>Mulai Analisis Gratis</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                        @endauth

                        <a href="#simulasi"
                           class="px-5 py-3 rounded-sm border border-hairline bg-surface text-ink text-sm font-semibold hover:border-zinc-950 hover:bg-subtle transition-all inline-flex items-center gap-2">
                            <span>Coba Simulasi Live</span>
                        </a>
                    </div>

                    <div class="pt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-muted border-t border-hairline">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-700"></span>
                            Matriks Pairwise AHP
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-700"></span>
                            Normalisasi Benefit &amp; Cost SAW
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-700"></span>
                            Audit NIB, NPWP &amp; SPPKP
                        </span>
                    </div>
                </div>

                {{-- Hero Right Interactive Vector Stage --}}
                <div class="lg:col-span-6 reveal-up" style="transition-delay: 120ms;">
                    <div x-data="landingHero()"
                         x-on:mousemove="handleMouseMove($event)"
                         x-on:mouseleave="resetParallax(); paused = false"
                         x-on:mouseenter="paused = true"
                         class="w-full rounded-2xl bg-[#eef7ef] border border-emerald-200/70 p-6 sm:p-8 lg:p-10 relative overflow-hidden min-h-[430px] sm:min-h-[470px] flex flex-col justify-between shadow-xs">

                        {{-- Top Status Pill --}}
                        <div class="flex items-center justify-between gap-2 relative z-10">
                            <span class="font-mono-tabular text-[10px] uppercase tracking-wider px-2.5 py-1 rounded-xs bg-white/80 border border-hairline text-muted">
                                Interactive Preview
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-emerald-200/80 text-[11px] font-mono-tabular text-emerald-900">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                <span x-text="slides[activeSlide].badge"></span>
                            </span>
                        </div>

                        {{-- Vector Stage with Mouse Parallax --}}
                        <div class="relative w-full h-[270px] sm:h-[300px] flex items-center justify-center my-3"
                             :style="`transform: translate3d(${mouseX * 0.45}px, ${mouseY * 0.45}px, 0); transition: transform 0.2s ease-out;`">

                            {{-- SLIDE 1 --}}
                            <div x-show="activeSlide === 0"
                                 x-transition:enter="transition ease-out duration-500"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute inset-0 flex items-center justify-center">
                                {{-- Floating Avatar Top-Left --}}
                                <div class="animate-float-slow absolute top-1 left-2 sm:left-4 w-12 h-12 rounded-full bg-[#b7e4bd] border-2 border-zinc-950 flex items-center justify-center overflow-hidden shadow-xs z-10">
                                    <svg viewBox="0 0 64 64" fill="none" class="w-10 h-10 mt-1">
                                        <path d="M14 62C14 50 22 44 32 44C42 44 50 50 50 62" fill="#ffffff" stroke="#09090b" stroke-width="2.5" stroke-linecap="round"/>
                                        <ellipse cx="32" cy="27" rx="11" ry="13" fill="#ffffff" stroke="#09090b" stroke-width="2.5"/>
                                        <path d="M21 24C21 15 26 11 33 11C40 11 44 15 43 22C39 19 34 18 28 20C24 21 22 23 21 24Z" fill="#09090b"/>
                                        <circle cx="28" cy="26" r="1.4" fill="#09090b"/>
                                        <circle cx="36" cy="26" r="1.4" fill="#09090b"/>
                                        <path d="M28 32C30 34.5 34 34.5 36 32" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </div>

                                {{-- Main Vector: Meditating Analyst --}}
                                <svg viewBox="0 0 360 300" fill="none" class="w-64 sm:w-[310px] h-auto">
                                    <path d="M92 112C76 92 84 64 108 64C122 64 128 76 120 84C112 92 104 80 112 66C122 46 150 38 168 50C178 56 176 68 168 68C160 68 160 54 172 44C188 32 216 38 228 58C236 72 226 84 218 78C210 72 218 58 234 62C256 68 270 92 254 114"
                                          stroke="#9ad1a2" stroke-width="2.6" stroke-linecap="round"/>
                                    <path d="M150 96C146 74 160 60 180 60C200 60 214 74 210 96C214 108 212 118 202 122H158C148 118 146 108 150 96Z" fill="#09090b"/>
                                    <ellipse cx="180" cy="88" rx="14" ry="16" fill="#ffffff" stroke="#09090b" stroke-width="2.5"/>
                                    <path d="M167 82C171 75 178 74 180 79C182 74 189 75 193 82" stroke="#09090b" stroke-width="2.5" stroke-linecap="round"/>
                                    <path d="M172 88C173.5 90 176.5 90 178 88" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                                    <path d="M182 88C183.5 90 186.5 90 188 88" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                                    <path d="M176 96C178.5 98.5 181.5 98.5 184 96" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                                    <path d="M174 104V114H186V104" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                                    <path d="M148 120L114 156C106 164 102 162 96 150L88 134" stroke="#09090b" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M212 120L246 156C254 164 258 162 264 150L272 134" stroke="#09090b" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="84" cy="134" r="8" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                                    <circle cx="276" cy="134" r="8" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                                    <path d="M146 116C146 112 214 112 214 116L222 182H138L146 116Z" fill="#93d09f" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                                    <path d="M138 182L106 206C96 214 98 228 114 232L178 238C194 240 212 236 226 230L248 220C262 214 260 200 248 194L222 182H138Z"
                                          fill="#ffffff" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                                    <path d="M142 204L214 222" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                                    <path d="M140 226C166 218 198 206 222 198" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                                </svg>

                                {{-- Floating Card 1 --}}
                                <div :style="`transform: translate3d(${mouseX * -0.5}px, ${mouseY * -0.5}px, 0);`"
                                     class="animate-float-reverse absolute bottom-1 left-1 sm:left-3 bg-white border border-zinc-900/15 rounded-2xl p-3.5 shadow-sm w-48 z-10">
                                    <div class="text-xs font-bold text-zinc-950">Evaluasi Kredit B2B</div>
                                    <div class="text-[11px] text-zinc-500 mt-0.5">50 Entitas &middot; AHP</div>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="px-2.5 py-0.5 rounded-full status-net30 text-[10px] font-semibold font-mono-tabular">NET_30</span>
                                        <div class="relative w-10 h-10 flex items-center justify-center">
                                            <svg viewBox="0 0 36 36" class="w-10 h-10 -rotate-90">
                                                <circle cx="18" cy="18" r="14" fill="none" stroke="#e4e4e7" stroke-width="3"/>
                                                <circle cx="18" cy="18" r="14" fill="none" stroke="#16a34a" stroke-width="3" stroke-dasharray="88" stroke-dashoffset="14" stroke-linecap="round"/>
                                            </svg>
                                            <span class="absolute text-[9px] font-bold font-mono-tabular text-zinc-900">84%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- SLIDE 2 --}}
                            <div x-show="activeSlide === 1"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-500"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute inset-0 flex items-center justify-center">
                                <svg viewBox="0 0 360 300" fill="none" class="w-64 sm:w-[310px] h-auto">
                                    <rect x="64" y="54" width="232" height="176" rx="16" fill="#ffffff" stroke="#09090b" stroke-width="2.6"/>
                                    <circle cx="84" cy="72" r="3.5" fill="#09090b"/>
                                    <circle cx="96" cy="72" r="3.5" fill="#93d09f"/>
                                    <circle cx="108" cy="72" r="3.5" fill="#d4d4d8"/>
                                    <line x1="64" y1="86" x2="296" y2="86" stroke="#09090b" stroke-width="2"/>
                                    <rect x="86" y="114" width="24" height="86" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2.2"/>
                                    <rect x="122" y="128" width="24" height="72" rx="4" fill="#b7e4bd" stroke="#09090b" stroke-width="2.2"/>
                                    <rect x="158" y="138" width="24" height="62" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2.2"/>
                                    <rect x="194" y="152" width="24" height="48" rx="4" fill="#e4e4e7" stroke="#09090b" stroke-width="2.2"/>
                                    <rect x="230" y="164" width="24" height="36" rx="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                                    <line x1="78" y1="200" x2="274" y2="200" stroke="#09090b" stroke-width="2.2" stroke-linecap="round"/>
                                    <path d="M98 104L134 118L170 124L206 140L242 152" stroke="#09090b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="288" cy="62" r="20" fill="#93d09f" stroke="#09090b" stroke-width="2.5"/>
                                    <path d="M279 62L285 68L298 55" stroke="#09090b" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>

                                <div class="animate-float-slow absolute bottom-1 right-1 sm:right-3 bg-white border border-zinc-900/15 rounded-2xl p-3.5 shadow-sm w-52 z-10">
                                    <div class="text-xs font-bold text-zinc-950">Konsistensi AHP</div>
                                    <div class="text-[11px] text-zinc-500 mt-0.5">CR 0.0074 &le; 0.10</div>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="px-2.5 py-0.5 rounded-full status-net30 text-[10px] font-semibold font-mono-tabular">KONSISTEN</span>
                                        <span class="text-[11px] font-bold font-mono-tabular text-zinc-900">&lambda; 5.033</span>
                                    </div>
                                </div>
                            </div>

                            {{-- SLIDE 3 --}}
                            <div x-show="activeSlide === 2"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-500"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute inset-0 flex items-center justify-center">
                                <svg viewBox="0 0 360 300" fill="none" class="w-64 sm:w-[310px] h-auto">
                                    <rect x="88" y="64" width="152" height="176" rx="14" transform="rotate(-6 88 64)" fill="#b7e4bd" stroke="#09090b" stroke-width="2.4"/>
                                    <rect x="106" y="54" width="158" height="184" rx="14" fill="#ffffff" stroke="#09090b" stroke-width="2.6"/>
                                    <line x1="128" y1="84" x2="212" y2="84" stroke="#09090b" stroke-width="2.6" stroke-linecap="round"/>
                                    <line x1="128" y1="98" x2="188" y2="98" stroke="#a1a1aa" stroke-width="2.4" stroke-linecap="round"/>
                                    <rect x="128" y="118" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                                    <path d="M132 126L135 129L141 123" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <line x1="154" y1="126" x2="236" y2="126" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                                    <rect x="128" y="148" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                                    <path d="M132 156L135 159L141 153" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <line x1="154" y1="156" x2="226" y2="156" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                                    <rect x="128" y="178" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                                    <path d="M132 186L135 189L141 183" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <line x1="154" y1="186" x2="214" y2="186" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                                    <path d="M254 140L292 154V186C292 208 274 224 254 232C234 224 216 208 216 186V154L254 140Z"
                                          fill="#93d09f" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                                    <path d="M242 184L251 193L268 175" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>

                                <div class="animate-float-reverse absolute bottom-1 left-1 sm:left-3 bg-white border border-zinc-900/15 rounded-2xl p-3.5 shadow-sm w-52 z-10">
                                    <div class="text-xs font-bold text-zinc-950">Audit Risiko &amp; SAW</div>
                                    <div class="text-[11px] text-zinc-500 mt-0.5">Rank #1 &middot; V = 0.9430</div>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="px-2.5 py-0.5 rounded-full border border-zinc-400 text-[10px] font-semibold font-mono-tabular text-zinc-800">VERIFIED</span>
                                        <span class="text-[11px] font-bold font-mono-tabular text-emerald-700">0 Flag</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom Controls & Caption --}}
                        <div class="text-center space-y-2.5 relative z-10">
                            <div class="flex items-center justify-center gap-2">
                                <template x-for="(slide, idx) in slides" :key="idx">
                                    <button type="button"
                                            x-on:click="activeSlide = idx"
                                            :aria-label="`Slide ${idx + 1}`"
                                            class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                            :class="activeSlide === idx ? 'w-6 bg-zinc-950' : 'w-2 bg-zinc-400 hover:bg-zinc-600'"></button>
                                </template>
                            </div>
                            <p class="text-xs sm:text-sm font-medium text-zinc-800 leading-snug max-w-[320px] mx-auto min-h-[2.25rem]">
                                <span x-text="slides[activeSlide].caption"></span>
                                <strong class="font-bold text-zinc-950">SPK Kredit B2B</strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. LIVE METRICS & TRUST STRIP --}}
        <section class="border-y border-hairline bg-surface">
            <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8">
                    <div class="reveal-up">
                        <div class="text-2xl sm:text-3xl font-bold font-mono-tabular text-ink" data-count-to="50" data-suffix="+">0+</div>
                        <div class="mt-1 text-xs font-medium text-muted">Entitas Bisnis B2B Terevaluasi</div>
                    </div>
                    <div class="reveal-up" style="transition-delay: 80ms;">
                        <div class="text-2xl sm:text-3xl font-bold font-mono-tabular text-ink" data-count-to="5">0</div>
                        <div class="mt-1 text-xs font-medium text-muted">Kriteria Pembobotan AHP</div>
                    </div>
                    <div class="reveal-up" style="transition-delay: 160ms;">
                        <div class="text-2xl sm:text-3xl font-bold font-mono-tabular text-emerald-700" data-count-to="0.0074" data-decimals="4">0.0000</div>
                        <div class="mt-1 text-xs font-medium text-muted">Consistency Ratio (CR &le; 0.10)</div>
                    </div>
                    <div class="reveal-up" style="transition-delay: 240ms;">
                        <div class="text-2xl sm:text-3xl font-bold font-mono-tabular text-ink" data-count-to="3">0</div>
                        <div class="mt-1 text-xs font-medium text-muted">Klasifikasi ToP (NET_30 / 14 / CBD)</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. METODOLOGI INTERAKTIF: AHP -> SAW -> AUDIT --}}
        <section id="metodologi" class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 py-16 lg:py-22">
            <div class="max-w-2xl reveal-up">
                <p class="text-[11px] font-mono-tabular font-semibold uppercase tracking-wider text-emerald-700">01 &middot; Pipeline Keputusan</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-ink">
                    Tiga Tahap Sistematis dari Bobot ke Rekomendasi
                </h2>
                <p class="mt-2.5 text-sm text-muted leading-relaxed">
                    Klik setiap tahapan untuk melihat bagaimana matriks AHP, normalisasi SAW, dan aturan audit bekerja secara terpadu.
                </p>
            </div>

            <div x-data="{ step: 0 }" class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Step Selector --}}
                <div class="lg:col-span-5 space-y-3 reveal-up">
                    <button type="button"
                            x-on:click="step = 0"
                            :class="step === 0 ? 'bg-surface border-zinc-950 shadow-xs' : 'bg-canvas border-hairline hover:bg-surface'"
                            class="w-full text-left p-5 rounded-xl border transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tabular text-[11px] font-semibold px-2 py-0.5 rounded-xs"
                                  :class="step === 0 ? 'bg-[#eef7ef] text-emerald-900' : 'bg-subtle text-muted'">TAHAP 01</span>
                            <span class="text-xs font-mono-tabular text-muted">Eigen &amp; CR</span>
                        </div>
                        <h3 class="mt-2.5 text-base font-bold text-ink">Pembobotan Kriteria (AHP)</h3>
                        <p class="mt-1 text-xs text-muted leading-relaxed">
                            Perbandingan berpasangan antar 5 kriteria menghasilkan vektor bobot prioritas dengan validasi <span class="font-mono-tabular text-ink">CR &le; 0.10</span>.
                        </p>
                    </button>

                    <button type="button"
                            x-on:click="step = 1"
                            :class="step === 1 ? 'bg-surface border-zinc-950 shadow-xs' : 'bg-canvas border-hairline hover:bg-surface'"
                            class="w-full text-left p-5 rounded-xl border transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tabular text-[11px] font-semibold px-2 py-0.5 rounded-xs"
                                  :class="step === 1 ? 'bg-[#eef7ef] text-emerald-900' : 'bg-subtle text-muted'">TAHAP 02</span>
                            <span class="text-xs font-mono-tabular text-muted">R &times; W = V</span>
                        </div>
                        <h3 class="mt-2.5 text-base font-bold text-ink">Normalisasi &amp; Ranking (SAW)</h3>
                        <p class="mt-1 text-xs text-muted leading-relaxed">
                            Setiap nilai entitas dinormalisasi berdasarkan atribut Benefit/Cost lalu dikalikan bobot AHP untuk menghasilkan skor preferensi <span class="font-mono-tabular text-ink">V</span>.
                        </p>
                    </button>

                    <button type="button"
                            x-on:click="step = 2"
                            :class="step === 2 ? 'bg-surface border-zinc-950 shadow-xs' : 'bg-canvas border-hairline hover:bg-surface'"
                            class="w-full text-left p-5 rounded-xl border transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tabular text-[11px] font-semibold px-2 py-0.5 rounded-xs"
                                  :class="step === 2 ? 'bg-[#eef7ef] text-emerald-900' : 'bg-subtle text-muted'">TAHAP 03</span>
                            <span class="text-xs font-mono-tabular text-muted">Legal Gate</span>
                        </div>
                        <h3 class="mt-2.5 text-base font-bold text-ink">Atomic Rule Audit &amp; ToP</h3>
                        <p class="mt-1 text-xs text-muted leading-relaxed">
                            Validasi dokumen legal (<span class="font-mono-tabular text-ink">NIB, NPWP, SPPKP</span>) dan deteksi flag risiko memastikan keputusan akhir aman sebelum disetujui.
                        </p>
                    </button>
                </div>

                {{-- Interactive Visual Panel --}}
                <div class="lg:col-span-7 bg-[#eef7ef] border border-emerald-200/70 rounded-2xl p-6 sm:p-8 min-h-[340px] flex flex-col justify-between reveal-up" style="transition-delay: 120ms;">
                    {{-- Step 0 Visual --}}
                    <div x-show="step === 0" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs font-mono-tabular uppercase tracking-wider text-emerald-900 font-semibold">Distribusi Bobot Prioritas AHP</div>
                                <div class="text-xs text-zinc-600 mt-0.5">Skala Saaty 1–9 &middot; Eigenvalue &lambda; max = 5.033</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full status-net30 text-[11px] font-mono-tabular font-semibold">CR 0.0074</span>
                        </div>
                        <div class="bg-white rounded-xl border border-zinc-900/10 p-5 space-y-3.5 shadow-2xs">
                            @foreach ([
                                ['C1 · Histori Pembayaran', '34%', 'w-[85%]', 'bg-[#93d09f]'],
                                ['C2 · Rasio Likuiditas', '24%', 'w-[62%]', 'bg-[#b7e4bd]'],
                                ['C3 · Omzet & Kapasitas', '18%', 'w-[48%]', 'bg-[#93d09f]'],
                                ['C4 · Lama Kemitraan', '14%', 'w-[36%]', 'bg-zinc-200'],
                                ['C5 · Legalitas Usaha', '10%', 'w-[26%]', 'bg-zinc-950'],
                            ] as [$label, $pct, $wClass, $bgClass])
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="font-medium text-ink">{{ $label }}</span>
                                        <span class="font-mono-tabular font-semibold text-ink">{{ $pct }}</span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-canvas border border-hairline overflow-hidden">
                                        <div class="h-full {{ $wClass }} {{ $bgClass }} rounded-full transition-all duration-700"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Step 1 Visual --}}
                    <div x-show="step === 1" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs font-mono-tabular uppercase tracking-wider text-emerald-900 font-semibold">Matriks Normalisasi &amp; Skor SAW</div>
                                <div class="text-xs text-zinc-600 mt-0.5">Contoh Peringkat Teratas Portofolio</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-white border border-hairline text-[11px] font-mono-tabular font-semibold text-ink">TOP 3 RANK</span>
                        </div>
                        <div class="bg-white rounded-xl border border-zinc-900/10 overflow-hidden shadow-2xs">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-canvas border-b border-hairline text-[10px] font-mono-tabular uppercase text-muted">
                                    <tr>
                                        <th class="px-4 py-2.5">Rank</th>
                                        <th class="px-4 py-2.5">Entitas</th>
                                        <th class="px-4 py-2.5">Skor V</th>
                                        <th class="px-4 py-2.5 text-right">Keputusan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline font-mono-tabular">
                                    <tr class="hover:bg-[#eef7ef]/50 transition-colors">
                                        <td class="px-4 py-3 font-bold">#1</td>
                                        <td class="px-4 py-3 font-sans font-semibold text-ink">PT Nusantara Logistik</td>
                                        <td class="px-4 py-3 font-bold text-emerald-700">0.9430</td>
                                        <td class="px-4 py-3 text-right"><span class="px-2 py-0.5 rounded-xs text-[10px] font-semibold status-net30">NET_30</span></td>
                                    </tr>
                                    <tr class="hover:bg-[#eef7ef]/50 transition-colors">
                                        <td class="px-4 py-3 font-bold">#2</td>
                                        <td class="px-4 py-3 font-sans font-semibold text-ink">CV Mitra Karya Mandiri</td>
                                        <td class="px-4 py-3 font-bold text-amber-700">0.7120</td>
                                        <td class="px-4 py-3 text-right"><span class="px-2 py-0.5 rounded-xs text-[10px] font-semibold status-net14">NET_14</span></td>
                                    </tr>
                                    <tr class="hover:bg-[#eef7ef]/50 transition-colors">
                                        <td class="px-4 py-3 font-bold">#3</td>
                                        <td class="px-4 py-3 font-sans font-semibold text-ink">UD Sinar Abadi</td>
                                        <td class="px-4 py-3 font-bold text-rose-700">0.4680</td>
                                        <td class="px-4 py-3 text-right"><span class="px-2 py-0.5 rounded-xs text-[10px] font-semibold status-cbd">CBD</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Step 2 Visual --}}
                    <div x-show="step === 2" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs font-mono-tabular uppercase tracking-wider text-emerald-900 font-semibold">Atomic Rule Audit Checklist</div>
                                <div class="text-xs text-zinc-600 mt-0.5">Gerbang kepatuhan dokumen sebelum aktivasi tempo</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full status-net30 text-[11px] font-mono-tabular font-semibold">0 FLAG</span>
                        </div>
                        <div class="bg-white rounded-xl border border-zinc-900/10 p-5 space-y-3 shadow-2xs">
                            @foreach ([
                                ['NIB (Nomor Induk Berusaha)', 'Terverifikasi OSS RBA', true],
                                ['NPWP Perusahaan Aktif', 'Sesuai Dossier Entitas', true],
                                ['SPPKP (Pengusaha Kena Pajak)', 'Status PKP Valid', true],
                                ['Riwayat Tunggakan > 30 Hari', 'Tidak Ada Pelanggaran', true],
                            ] as [$doc, $desc, $ok])
                                <div class="flex items-center justify-between p-2.5 rounded-sm bg-canvas border border-hairline">
                                    <div class="flex items-center gap-3">
                                        <span class="w-6 h-6 rounded-xs bg-[#93d09f] border border-zinc-950 flex items-center justify-center text-zinc-950">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <div>
                                            <div class="text-xs font-semibold text-ink">{{ $doc }}</div>
                                            <div class="text-[11px] text-muted">{{ $desc }}</div>
                                        </div>
                                    </div>
                                    <span class="font-mono-tabular text-[10px] font-semibold text-emerald-700">PASS</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. INTERACTIVE CREDIT & SAW MINI-SIMULATOR --}}
        <section id="simulasi" class="border-y border-hairline bg-surface py-16 lg:py-22">
            <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 reveal-up">
                    <div class="max-w-2xl">
                        <p class="text-[11px] font-mono-tabular font-semibold uppercase tracking-wider text-emerald-700">02 &middot; Simulasi Interaktif</p>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-ink">
                            Uji Kalkulasi Skor SAW &amp; Rekomendasi ToP
                        </h2>
                        <p class="mt-2 text-sm text-muted">
                            Geser parameter kriteria di bawah ini untuk melihat perubahan skor preferensi <span class="font-mono-tabular text-ink">V</span> dan keputusan kredit secara langsung.
                        </p>
                    </div>
                </div>

                <div x-data="creditSimulator()" class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
                    {{-- Left Sliders --}}
                    <div class="lg:col-span-7 bg-canvas border border-hairline rounded-2xl p-6 sm:p-7 space-y-5 reveal-up">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-hairline">
                            <span class="text-xs font-semibold text-ink">Parameter Klien B2B</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" x-on:click="applyPreset('ideal')"
                                        class="px-2.5 py-1 rounded-xs text-[11px] font-medium border border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100 transition-colors cursor-pointer">
                                    Klien Ideal
                                </button>
                                <button type="button" x-on:click="applyPreset('medium')"
                                        class="px-2.5 py-1 rounded-xs text-[11px] font-medium border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100 transition-colors cursor-pointer">
                                    Risiko Menengah
                                </button>
                                <button type="button" x-on:click="applyPreset('high')"
                                        class="px-2.5 py-1 rounded-xs text-[11px] font-medium border border-rose-300 bg-rose-50 text-rose-900 hover:bg-rose-100 transition-colors cursor-pointer">
                                    High Risk
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <label for="sim-c1" class="font-medium text-ink">C1 &middot; Ketepatan Histori Pembayaran <span class="font-mono-tabular text-muted">(Bobot 34%)</span></label>
                                    <span class="font-mono-tabular font-bold text-ink" x-text="scores.c1"></span>
                                </div>
                                <input id="sim-c1" type="range" min="0" max="100" x-model.number="scores.c1" class="swiss-range">
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <label for="sim-c2" class="font-medium text-ink">C2 &middot; Kesehatan Rasio Likuiditas <span class="font-mono-tabular text-muted">(Bobot 24%)</span></label>
                                    <span class="font-mono-tabular font-bold text-ink" x-text="scores.c2"></span>
                                </div>
                                <input id="sim-c2" type="range" min="0" max="100" x-model.number="scores.c2" class="swiss-range">
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <label for="sim-c3" class="font-medium text-ink">C3 &middot; Omzet &amp; Stabilitas Order <span class="font-mono-tabular text-muted">(Bobot 18%)</span></label>
                                    <span class="font-mono-tabular font-bold text-ink" x-text="scores.c3"></span>
                                </div>
                                <input id="sim-c3" type="range" min="0" max="100" x-model.number="scores.c3" class="swiss-range">
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <label for="sim-c4" class="font-medium text-ink">C4 &middot; Lama Kemitraan B2B <span class="font-mono-tabular text-muted">(Bobot 14%)</span></label>
                                    <span class="font-mono-tabular font-bold text-ink" x-text="scores.c4"></span>
                                </div>
                                <input id="sim-c4" type="range" min="0" max="100" x-model.number="scores.c4" class="swiss-range">
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <label for="sim-c5" class="font-medium text-ink">C5 &middot; Kelengkapan Legalitas (NIB/NPWP/SPPKP) <span class="font-mono-tabular text-muted">(Bobot 10%)</span></label>
                                    <span class="font-mono-tabular font-bold text-ink" x-text="scores.c5"></span>
                                </div>
                                <input id="sim-c5" type="range" min="0" max="100" x-model.number="scores.c5" class="swiss-range">
                            </div>
                        </div>
                    </div>

                    {{-- Right Live Result Card --}}
                    <div class="lg:col-span-5 bg-[#eef7ef] border border-emerald-200/80 rounded-2xl p-6 sm:p-8 flex flex-col justify-between reveal-up" style="transition-delay: 120ms;">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-tabular text-[11px] uppercase tracking-wider text-emerald-900 font-semibold">Output Keputusan Live</span>
                            <span class="px-3 py-1 rounded-full text-xs font-mono-tabular font-bold transition-colors"
                                  :class="decision.statusClass"
                                  x-text="decision.code"></span>
                        </div>

                        <div class="my-6 bg-white rounded-2xl border border-zinc-900/10 p-6 flex items-center gap-6 shadow-xs">
                            <div class="relative w-28 h-28 shrink-0 flex items-center justify-center">
                                <svg viewBox="0 0 100 100" class="w-28 h-28 -rotate-90">
                                    <circle cx="50" cy="50" r="44" fill="none" stroke="#e4e4e7" stroke-width="8"/>
                                    <circle cx="50" cy="50" r="44" fill="none"
                                            :stroke="decision.ringColor"
                                            stroke-width="8"
                                            stroke-dasharray="276.46"
                                            :stroke-dashoffset="ringOffset"
                                            stroke-linecap="round"
                                            class="transition-all duration-300"/>
                                </svg>
                                <div class="absolute text-center">
                                    <div class="text-xl font-bold font-mono-tabular text-ink" x-text="`${percentage}%`"></div>
                                    <div class="text-[10px] font-mono-tabular text-muted">SKOR</div>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-mono-tabular text-muted">Skor Preferensi SAW (V)</div>
                                <div class="text-3xl font-bold font-mono-tabular text-ink mt-0.5" x-text="preferenceScore.toFixed(4)"></div>
                                <div class="mt-2 text-xs font-semibold text-ink" x-text="decision.label"></div>
                            </div>
                        </div>

                        <div class="bg-white/85 border border-hairline rounded-xl p-4 text-xs text-muted leading-relaxed">
                            <strong class="text-ink font-semibold">Catatan Audit:</strong>
                            <span x-text="decision.note"></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 6. BENTO GRID FITUR UTAMA --}}
        <section id="fitur" class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 py-16 lg:py-22">
            <div class="max-w-2xl reveal-up">
                <p class="text-[11px] font-mono-tabular font-semibold uppercase tracking-wider text-emerald-700">03 &middot; Kapabilitas Platform</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-ink">
                    Dirancang untuk Tim Analis Kredit B2B
                </h2>
            </div>

            <div class="mt-10 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="reveal-up bg-surface border border-hairline rounded-2xl p-6 sm:p-7 hover:border-zinc-950 hover:-translate-y-0.5 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tabular text-[11px] px-2.5 py-0.5 rounded-xs bg-[#eef7ef] text-emerald-900 font-semibold">AHP INSPECTOR</span>
                        <span class="font-mono-tabular text-xs text-muted">CR &le; 0.10</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-ink">Kalibrasi Bobot &amp; Uji Konsistensi</h3>
                    <p class="mt-2 text-xs sm:text-sm text-muted leading-relaxed">
                        Pratinjau perubahan bobot matriks berpasangan sebelum diterapkan ke seluruh portofolio nasabah, lengkap dengan perhitungan &lambda; max, CI, dan CR.
                    </p>
                </div>

                <div class="reveal-up bg-surface border border-hairline rounded-2xl p-6 sm:p-7 hover:border-zinc-950 hover:-translate-y-0.5 transition-all" style="transition-delay: 80ms;">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tabular text-[11px] px-2.5 py-0.5 rounded-xs bg-[#eef7ef] text-emerald-900 font-semibold">DRILLDOWN MATRIX</span>
                        <span class="font-mono-tabular text-xs text-muted">R &times; W</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-ink">Transparansi Skor per Kriteria</h3>
                    <p class="mt-2 text-xs sm:text-sm text-muted leading-relaxed">
                        Lacak nilai mentah, matriks ternormalisasi (R), hingga kontribusi bobot (W &times; R) untuk setiap entitas sehingga keputusan dapat dipertanggungjawabkan.
                    </p>
                </div>

                <div id="audit" class="reveal-up bg-surface border border-hairline rounded-2xl p-6 sm:p-7 hover:border-zinc-950 hover:-translate-y-0.5 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tabular text-[11px] px-2.5 py-0.5 rounded-xs bg-[#eef7ef] text-emerald-900 font-semibold">CUSTOMER DOSSIER</span>
                        <span class="font-mono-tabular text-xs text-muted">NIB &middot; NPWP &middot; SPPKP</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-ink">Dossier Entitas &amp; Audit Legalitas</h3>
                    <p class="mt-2 text-xs sm:text-sm text-muted leading-relaxed">
                        Setiap profil pelanggan dilengkapi riwayat transaksi, kelengkapan dokumen legalitas, serta deteksi anomali untuk mencegah persetujuan kredit berisiko tinggi.
                    </p>
                </div>

                <div class="reveal-up bg-surface border border-hairline rounded-2xl p-6 sm:p-7 hover:border-zinc-950 hover:-translate-y-0.5 transition-all" style="transition-delay: 80ms;">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-tabular text-[11px] px-2.5 py-0.5 rounded-xs bg-[#eef7ef] text-emerald-900 font-semibold">BATCH PIPELINE</span>
                        <span class="font-mono-tabular text-xs text-muted">CSV IMPORT / EXPORT</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-ink">Impor &amp; Ekspor Portofolio Massal</h3>
                    <p class="mt-2 text-xs sm:text-sm text-muted leading-relaxed">
                        Sinkronkan puluhan hingga ratusan data pelanggan B2B sekaligus melalui CSV dan unduh laporan peringkat akhir untuk komite kredit.
                    </p>
                </div>
            </div>
        </section>

        {{-- 7. CTA PENUTUP --}}
        <section class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 pb-16 lg:pb-20">
            <div class="reveal-up rounded-2xl bg-[#eef7ef] border border-emerald-200/80 p-8 sm:p-12 flex flex-col lg:flex-row items-center justify-between gap-8">
                <div class="max-w-xl space-y-3 text-center lg:text-left">
                    <span class="inline-block font-mono-tabular text-[11px] uppercase tracking-wider px-2.5 py-0.5 rounded-xs bg-white border border-hairline text-emerald-900 font-semibold">
                        Siap Digunakan
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">
                        Mulai Evaluasi Kelayakan Kredit B2B Sekarang
                    </h2>
                    <p class="text-sm text-zinc-700 leading-relaxed">
                        Masuk menggunakan akun analis Anda atau daftarkan akun baru untuk mengakses dashboard portofolio dan AHP Inspector.
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3 shrink-0">
                    @auth
                        <a href="{{ route('spk.dashboard') }}"
                           class="px-6 py-3 rounded-sm bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-colors">
                            Buka Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="px-6 py-3 rounded-sm border border-zinc-950/20 bg-white text-ink text-sm font-semibold hover:bg-canvas transition-colors">
                            Masuk ke Sistem
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-6 py-3 rounded-sm bg-zinc-950 text-white text-sm font-semibold hover:bg-zinc-800 transition-colors">
                            Daftar Akun Analis
                        </a>
                    @endauth
                </div>
            </div>
        </section>
    </main>

    {{-- FOOTER --}}
    <footer class="border-t border-hairline bg-surface">
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 py-6 text-xs text-muted flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="inline-block w-2 h-2 bg-emerald-700 rounded-xs"></span>
                <span class="font-semibold text-ink">SPK KREDIT B2B</span>
                <span>&middot; Evaluasi Term of Payment B2B</span>
            </div>
            <div class="font-mono-tabular">
                AHP &middot; SAW &middot; Laravel {{ app()->version() }}
            </div>
        </div>
    </footer>

</body>
</html>
