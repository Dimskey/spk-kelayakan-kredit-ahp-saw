@props([
    'compact' => false,
    'showSubtitle' => true,
    'size' => 'md',
    'wordmarkClass' => '',
])

@php
    $iconBox = $size === 'sm' ? 'w-8 h-8' : 'w-9 h-9';
    $titleSize = $size === 'sm' ? 'text-xs' : 'text-sm';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 min-w-0 select-none']) }} title="SPK Kredit B2B — Sistem Evaluasi Term of Payment">
    <span class="{{ $iconBox }} shrink-0 rounded-xl overflow-hidden inline-flex items-center justify-center shadow-xs border border-blue-900/15">
        <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            <rect width="36" height="36" rx="9" fill="#1E3A8A"/>
            <rect x="7" y="21" width="5" height="8" rx="1.5" fill="#93C5FD"/>
            <rect x="14.5" y="15" width="5" height="14" rx="1.5" fill="#BFDBFE"/>
            <rect x="22" y="9" width="5" height="20" rx="1.5" fill="#FFFFFF"/>
            <path d="M7.5 14L13.5 9.5L18.5 12L28 6.5" stroke="#60A5FA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="28" cy="6.5" r="2" fill="#FFFFFF"/>
        </svg>
    </span>

    @if (! $compact)
        <div data-brand-wordmark class="min-w-0 leading-tight {{ $wordmarkClass }}">
            <div class="flex items-center gap-1.5">
                <span class="{{ $titleSize }} font-bold tracking-tight text-slate-900 whitespace-nowrap">SPK Kredit</span>
                <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-md bg-blue-50 text-blue-700 border border-blue-200 tracking-wide">B2B</span>
            </div>
            @if ($showSubtitle)
                <div class="mt-0.5 text-[11px] font-medium text-slate-500 truncate">
                    Evaluasi Kelayakan Tempo
                </div>
            @endif
        </div>
    @endif
</div>
