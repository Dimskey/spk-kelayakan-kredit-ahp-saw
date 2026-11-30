<div x-data="{
        activeSlide: 0,
        slides: [
            'Make your credit analysis easier and organized with',
            'Validate AHP criteria weights with real-time consistency checks on',
            'Transparent SAW ranking & atomic rule audit for every client in'
        ],
        init() {
            setInterval(() => {
                this.activeSlide = (this.activeSlide + 1) % 3;
            }, 4000);
        }
     }"
     class="w-full h-full rounded-2xl bg-[#eef7ef] flex flex-col items-center justify-between px-5 py-6 sm:px-8 sm:py-8 lg:px-10 lg:py-10 relative overflow-hidden">

    {{-- Top Status Pill --}}
    <div class="w-full flex items-center justify-between lg:justify-end gap-2">
        <span class="lg:hidden inline-flex items-center gap-1.5 text-[11px] font-semibold text-zinc-800">
            <span class="w-2 h-2 rounded-xs bg-zinc-950"></span>
            SPK Kredit B2B
        </span>
        <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-white/85 border border-emerald-200/80 text-[10px] sm:text-[11px] font-mono-tabular text-emerald-900">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            AHP CR 0.0074
        </span>
    </div>

    {{-- Auto-Rotating Vector Stage (Fixed height to prevent layout shift) --}}
    <div class="relative w-full max-w-[300px] sm:max-w-[360px] lg:max-w-[400px] h-[250px] sm:h-[300px] lg:h-[320px] flex items-center justify-center my-2 sm:my-4">

        {{-- SLIDE 1: Meditating Analyst + Floating Evaluation Card --}}
        <div x-show="activeSlide === 0"
             x-transition:enter="transition ease-out duration-500"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute inset-0 flex items-center justify-center">
            {{-- Top-Left Floating Vector Avatar --}}
            <div class="absolute top-1 left-2 sm:top-2 sm:left-3 w-10 h-10 sm:w-12 sm:h-12 lg:w-14 lg:h-14 rounded-full bg-[#b7e4bd] border-2 border-zinc-950 flex items-center justify-center overflow-hidden shadow-xs z-10">
                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 sm:w-10 sm:h-10 lg:w-12 lg:h-12 mt-1">
                    <path d="M14 62C14 50 22 44 32 44C42 44 50 50 50 62" fill="#ffffff" stroke="#09090b" stroke-width="2.5" stroke-linecap="round"/>
                    <rect x="28" y="38" width="8" height="9" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                    <ellipse cx="32" cy="27" rx="11" ry="13" fill="#ffffff" stroke="#09090b" stroke-width="2.5"/>
                    <path d="M21 24C21 15 26 11 33 11C40 11 44 15 43 22C39 19 34 18 28 20C24 21 22 23 21 24Z" fill="#09090b"/>
                    <path d="M35 12C37 8 42 9 41 14" stroke="#09090b" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="28" cy="26" r="1.4" fill="#09090b"/>
                    <circle cx="36" cy="26" r="1.4" fill="#09090b"/>
                    <path d="M28 32C30 34.5 34 34.5 36 32" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>

            {{-- Right Floating Vector Avatar --}}
            <div class="absolute top-1/2 right-1 sm:right-0 -translate-y-4 w-9 h-9 sm:w-11 sm:h-11 lg:w-13 lg:h-13 rounded-full bg-white border-2 border-zinc-950 flex items-center justify-center overflow-hidden shadow-xs z-10">
                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 sm:w-10 sm:h-10 lg:w-11 lg:h-11 mt-1">
                    <path d="M17 34C16 20 22 12 32 12C42 12 48 20 47 34L44 40H20L17 34Z" fill="#09090b"/>
                    <path d="M16 62C16 51 23 46 32 46C41 46 48 51 48 62" fill="#b7e4bd" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                    <ellipse cx="32" cy="29" rx="10" ry="11.5" fill="#ffffff" stroke="#09090b" stroke-width="2.3"/>
                    <path d="M22 25C25 20 30 19 32 23C35 19 39 20 42 25" stroke="#09090b" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="28.5" cy="29" r="1.3" fill="#09090b"/>
                    <circle cx="35.5" cy="29" r="1.3" fill="#09090b"/>
                    <ellipse cx="32" cy="34.5" rx="2.2" ry="2.6" fill="#09090b"/>
                </svg>
            </div>

            {{-- Vector 1: Meditating Analyst --}}
            <svg viewBox="0 0 360 300" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-56 sm:w-72 lg:w-[320px] h-auto">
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
                <path d="M144 140L116 170C106 178 96 174 88 156L80 140" stroke="#09090b" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M212 120L246 156C254 164 258 162 264 150L272 134" stroke="#09090b" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M216 140L244 170C254 178 264 174 272 156L280 140" stroke="#09090b" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M148 120L116 156L124 168L150 142Z" fill="#93d09f"/>
                <path d="M212 120L244 156L236 168L210 142Z" fill="#93d09f"/>
                <circle cx="84" cy="134" r="8" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                <path d="M81 131C83 127 87 127 87 132" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                <circle cx="276" cy="134" r="8" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                <path d="M273 132C273 127 277 127 279 131" stroke="#09090b" stroke-width="2" stroke-linecap="round"/>
                <path d="M146 116C146 112 214 112 214 116L222 182H138L146 116Z" fill="#93d09f" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M180 164C180 164 163 152 163 141C163 135 168 131 173 134C176.5 136 180 140 180 140C180 140 183.5 136 187 134C192 131 197 135 197 141C197 152 180 164 180 164Z"
                      fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M138 182L106 206C96 214 98 228 114 232L178 238C194 240 212 236 226 230L248 220C262 214 260 200 248 194L222 182H138Z"
                      fill="#ffffff" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M142 204L214 222" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M140 226C166 218 198 206 222 198" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>
                <ellipse cx="104" cy="224" rx="10" ry="6" transform="rotate(-15 104 224)" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
                <ellipse cx="252" cy="222" rx="10" ry="6" transform="rotate(15 252 222)" fill="#ffffff" stroke="#09090b" stroke-width="2.4"/>
            </svg>

            {{-- Floating Card 1 --}}
            <div class="absolute bottom-1 left-0 sm:bottom-3 sm:left-2 bg-white border border-zinc-900/15 rounded-xl sm:rounded-2xl p-2.5 sm:p-4 shadow-sm w-40 sm:w-48 z-10">
                <div class="text-[11px] sm:text-xs font-bold text-zinc-950">Evaluasi Kredit B2B</div>
                <div class="text-[10px] sm:text-[11px] text-zinc-500 mt-0.5">50 Entitas · AHP</div>
                <div class="mt-2 sm:mt-3 flex items-center justify-between">
                    <span class="px-2 sm:px-2.5 py-0.5 rounded-full border border-zinc-400 text-[9px] sm:text-[10px] font-semibold font-mono-tabular text-zinc-800">NET_30</span>
                    <div class="relative w-8 h-8 sm:w-10 sm:h-10 flex items-center justify-center">
                        <svg viewBox="0 0 36 36" class="w-8 h-8 sm:w-10 sm:h-10 -rotate-90">
                            <circle cx="18" cy="18" r="14" fill="none" stroke="#e4e4e7" stroke-width="3"/>
                            <circle cx="18" cy="18" r="14" fill="none" stroke="#16a34a" stroke-width="3" stroke-dasharray="88" stroke-dashoffset="14" stroke-linecap="round"/>
                        </svg>
                        <span class="absolute text-[8px] sm:text-[9px] font-bold font-mono-tabular text-zinc-900">84%</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- SLIDE 2: AHP Matrix & Chart Board Vector --}}
        <div x-show="activeSlide === 1"
             x-cloak
             x-transition:enter="transition ease-out duration-500"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute inset-0 flex items-center justify-center">
            {{-- Vector 2: AHP Analytics Dashboard & Pairwise Matrix --}}
            <svg viewBox="0 0 360 300" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-56 sm:w-72 lg:w-[320px] h-auto">
                {{-- Decorative Swirl --}}
                <path d="M62 96C50 76 68 50 92 60" stroke="#9ad1a2" stroke-width="2.6" stroke-linecap="round"/>
                <path d="M276 58C296 48 312 68 298 90" stroke="#9ad1a2" stroke-width="2.6" stroke-linecap="round"/>

                {{-- Main Analytics Board --}}
                <rect x="64" y="54" width="232" height="176" rx="16" fill="#ffffff" stroke="#09090b" stroke-width="2.6"/>
                {{-- Window Dots --}}
                <circle cx="84" cy="72" r="3.5" fill="#09090b"/>
                <circle cx="96" cy="72" r="3.5" fill="#93d09f"/>
                <circle cx="108" cy="72" r="3.5" fill="#d4d4d8"/>
                <line x1="64" y1="86" x2="296" y2="86" stroke="#09090b" stroke-width="2"/>

                {{-- Bar Chart (Criteria Weights C1..C5) --}}
                <rect x="86" y="114" width="24" height="86" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2.2"/>
                <rect x="122" y="128" width="24" height="72" rx="4" fill="#b7e4bd" stroke="#09090b" stroke-width="2.2"/>
                <rect x="158" y="138" width="24" height="62" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2.2"/>
                <rect x="194" y="152" width="24" height="48" rx="4" fill="#e4e4e7" stroke="#09090b" stroke-width="2.2"/>
                <rect x="230" y="164" width="24" height="36" rx="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                <line x1="78" y1="200" x2="274" y2="200" stroke="#09090b" stroke-width="2.2" stroke-linecap="round"/>

                {{-- Trend Line Above Bars --}}
                <path d="M98 104L134 118L170 124L206 140L242 152" stroke="#09090b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="98" cy="104" r="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                <circle cx="134" cy="118" r="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                <circle cx="170" cy="124" r="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                <circle cx="206" cy="140" r="4" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>
                <circle cx="242" cy="152" r="4" fill="#93d09f" stroke="#09090b" stroke-width="2.2"/>

                {{-- Floating Check Badge Top-Right --}}
                <circle cx="288" cy="62" r="20" fill="#93d09f" stroke="#09090b" stroke-width="2.5"/>
                <path d="M279 62L285 68L298 55" stroke="#09090b" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            {{-- Floating Card 2 --}}
            <div class="absolute bottom-1 right-0 sm:bottom-3 sm:right-2 bg-white border border-zinc-900/15 rounded-xl sm:rounded-2xl p-2.5 sm:p-4 shadow-sm w-44 sm:w-52 z-10">
                <div class="text-[11px] sm:text-xs font-bold text-zinc-950">Konsistensi AHP</div>
                <div class="text-[10px] sm:text-[11px] text-zinc-500 mt-0.5">CR 0.0074 ≤ 0.10</div>
                <div class="mt-2 sm:mt-3 flex items-center justify-between">
                    <span class="px-2 sm:px-2.5 py-0.5 rounded-full border border-emerald-400 bg-emerald-50 text-[9px] sm:text-[10px] font-semibold font-mono-tabular text-emerald-900">KONSISTEN</span>
                    <span class="text-[10px] font-bold font-mono-tabular text-zinc-900">λ 5.033</span>
                </div>
            </div>
        </div>

        {{-- SLIDE 3: Document Audit & Shield Verification Vector --}}
        <div x-show="activeSlide === 2"
             x-cloak
             x-transition:enter="transition ease-out duration-500"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute inset-0 flex items-center justify-center">
            {{-- Vector 3: Verified Dossier & Anti-Fraud Shield --}}
            <svg viewBox="0 0 360 300" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-56 sm:w-72 lg:w-[320px] h-auto">
                {{-- Decorative Rings --}}
                <circle cx="88" cy="76" r="10" fill="#b7e4bd" stroke="#09090b" stroke-width="2.2"/>
                <circle cx="278" cy="206" r="8" fill="#ffffff" stroke="#09090b" stroke-width="2.2"/>

                {{-- Back Document Card --}}
                <rect x="88" y="64" width="152" height="176" rx="14" transform="rotate(-6 88 64)" fill="#b7e4bd" stroke="#09090b" stroke-width="2.4"/>

                {{-- Front Document Dossier --}}
                <rect x="106" y="54" width="158" height="184" rx="14" fill="#ffffff" stroke="#09090b" stroke-width="2.6"/>
                <line x1="128" y1="84" x2="212" y2="84" stroke="#09090b" stroke-width="2.6" stroke-linecap="round"/>
                <line x1="128" y1="98" x2="188" y2="98" stroke="#a1a1aa" stroke-width="2.4" stroke-linecap="round"/>

                {{-- Verified Checklist Rows (NIB, NPWP, SPPKP) --}}
                <rect x="128" y="118" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                <path d="M132 126L135 129L141 123" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="154" y1="126" x2="236" y2="126" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>

                <rect x="128" y="148" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                <path d="M132 156L135 159L141 153" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="154" y1="156" x2="226" y2="156" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>

                <rect x="128" y="178" width="16" height="16" rx="4" fill="#93d09f" stroke="#09090b" stroke-width="2"/>
                <path d="M132 186L135 189L141 183" stroke="#09090b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="154" y1="186" x2="214" y2="186" stroke="#09090b" stroke-width="2.4" stroke-linecap="round"/>

                {{-- Shield Emblem Bottom-Right --}}
                <path d="M254 140L292 154V186C292 208 274 224 254 232C234 224 216 208 216 186V154L254 140Z"
                      fill="#93d09f" stroke="#09090b" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M242 184L251 193L268 175" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            {{-- Floating Card 3 --}}
            <div class="absolute bottom-1 left-0 sm:bottom-3 sm:left-2 bg-white border border-zinc-900/15 rounded-xl sm:rounded-2xl p-2.5 sm:p-4 shadow-sm w-44 sm:w-52 z-10">
                <div class="text-[11px] sm:text-xs font-bold text-zinc-950">Audit Risiko &amp; SAW</div>
                <div class="text-[10px] sm:text-[11px] text-zinc-500 mt-0.5">Rank #1 · V = 0.9430</div>
                <div class="mt-2 sm:mt-3 flex items-center justify-between">
                    <span class="px-2 sm:px-2.5 py-0.5 rounded-full border border-zinc-400 text-[9px] sm:text-[10px] font-semibold font-mono-tabular text-zinc-800">VERIFIED</span>
                    <span class="text-[10px] font-bold font-mono-tabular text-emerald-700">0 Flag</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Auto-Synced Carousel Dots & Tagline --}}
    <div class="text-center space-y-2 sm:space-y-3.5">
        <div class="flex items-center justify-center gap-1.5">
            <template x-for="idx in [0, 1, 2]" :key="idx">
                <span class="h-1.5 rounded-full transition-all duration-300"
                      :class="activeSlide === idx ? 'w-5 bg-zinc-950' : 'w-1.5 bg-zinc-400'"></span>
            </template>
        </div>
        <p class="text-xs sm:text-sm lg:text-base font-medium text-zinc-800 leading-snug max-w-[280px] sm:max-w-[310px] mx-auto min-h-[2.5rem] flex items-center justify-center">
            <span>
                <span x-text="slides[activeSlide]"></span>
                <strong class="font-bold text-zinc-950">SPK Kredit B2B</strong>
            </span>
        </p>
    </div>
</div>
