<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk — SPK Kredit B2B (AHP & SAW)')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=blue-1">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=blue-1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink antialiased selection:bg-zinc-900 selection:text-white">
    <main class="min-h-screen flex flex-col lg:grid lg:grid-cols-2">
        {{-- Left Column: Primary Auth Form (Rendered first on mobile & left on desktop) --}}
        <section class="flex-1 bg-surface flex flex-col justify-between px-6 py-7 sm:px-10 lg:px-14">
            <div class="flex items-center justify-between gap-2 text-xs font-semibold tracking-tight text-ink">
                <x-brand-logo size="sm" :show-subtitle="false" />
                <span class="font-mono-tabular text-[10px] uppercase tracking-wider px-2 py-0.5 rounded-xs border border-hairline bg-canvas text-muted">
                    Auth Portal
                </span>
            </div>

            <div class="w-full max-w-[380px] mx-auto my-auto py-8">
                @yield('content')
            </div>

            <div class="border-t border-hairline pt-4 text-[11px] text-muted flex items-center justify-between gap-2">
                <span>Evaluasi Term of Payment B2B</span>
                <span class="font-mono-tabular">AHP &middot; SAW</span>
            </div>
        </section>

        {{-- Right Column: Vector Showcase Panel --}}
        <aside class="flex p-3 sm:p-4 lg:p-5 bg-surface">
            @include('auth.partials.showcase-panel')
        </aside>
    </main>
</body>
</html>
