@props([
    'compact' => false,
    'showSubtitle' => true,
    'size' => 'md',
    'wordmarkClass' => '',
])

@php
    $iconBox = $size === 'sm' ? 'w-7 h-7' : 'w-8 h-8';
    $titleSize = $size === 'sm' ? 'text-xs' : 'text-[13px]';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 min-w-0 select-none']) }} title="SPK Kredit B2B — AHP & SAW Engine">
    <span class="{{ $iconBox }} shrink-0 rounded-md overflow-hidden inline-flex items-center justify-center border border-[#0b3b2d]/20">
        <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            <rect width="36" height="36" rx="7" fill="#0F4C3A"/>
            <rect x="7" y="21" width="5" height="8" rx="1.5" fill="#6EE7B7"/>
            <rect x="14.5" y="15" width="5" height="14" rx="1.5" fill="#A7F3D0"/>
            <rect x="22" y="9" width="5" height="20" rx="1.5" fill="#FFFFFF"/>
            <path d="M7.5 14L13.5 9.5L18.5 12L28 6.5" stroke="#6EE7B7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="28" cy="6.5" r="2" fill="#FFFFFF"/>
        </svg>
    </span>

    @if (! $compact)
        <div data-brand-wordmark class="min-w-0 leading-tight {{ $wordmarkClass }}">
            <div class="flex items-center gap-1.5">
                <span class="{{ $titleSize }} font-bold tracking-tight text-ink whitespace-nowrap">SPK KREDIT</span>
                <span class="px-1 py-0.5 text-[9px] font-mono-tabular font-semibold rounded-xs bg-[#0F4C3A] text-[#d1fae5] tracking-wider">B2B</span>
            </div>
            @if ($showSubtitle)
                <div class="mt-0.5 text-[9.5px] font-mono-tabular uppercase tracking-wider text-sidebar-muted truncate">
                    AHP &middot; SAW Engine
                </div>
            @endif
        </div>
    @endif
</div>
