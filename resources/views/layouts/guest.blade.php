<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk — SPK Kredit B2B (AHP & SAW)')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-zinc-950 antialiased selection:bg-zinc-900 selection:text-white">
    <main class="min-h-screen flex flex-col lg:grid lg:grid-cols-2">
        {{-- Form Column (below showcase on mobile/tablet, left on desktop) --}}
        <section class="flex-1 flex flex-col justify-center px-5 py-7 sm:px-10 sm:py-10 lg:px-16 order-2 lg:order-1">
            <div class="w-full max-w-[380px] mx-auto">
                <div class="mb-6 sm:mb-8 flex items-center justify-center lg:justify-start gap-2 text-xs font-semibold tracking-tight text-zinc-700">
                    <span class="inline-block w-2.5 h-2.5 bg-zinc-950 rounded-xs"></span>
                    <span>SPK KREDIT B2B</span>
                    <span class="text-zinc-300">/</span>
                    <span class="font-mono-tabular text-zinc-500">AHP &amp; SAW</span>
                </div>

                @yield('content')
            </div>
        </section>

        {{-- Showcase Column (top hero on mobile/tablet, right column on desktop) --}}
        <aside class="flex p-3 sm:p-4 lg:p-5 bg-white order-1 lg:order-2">
            @include('auth.partials.showcase-panel')
        </aside>
    </main>
</body>
</html>
