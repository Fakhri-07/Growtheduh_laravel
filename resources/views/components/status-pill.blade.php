{{-- Coloured status label. color: warning | success | danger | info | gray --}}
@props(['color' => 'gray', 'label'])
@php
    $styles = [
        'warning' => 'bg-sand-soft text-[#8a6d1f] ring-sand/60',
        'success' => 'bg-brand-soft text-brand-dark ring-brand/15',
        'danger' => 'bg-red-50 text-danger ring-danger/15',
        'info' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'gray' => 'bg-canvas text-muted ring-line',
    ][$color] ?? 'bg-canvas text-muted ring-line';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {$styles}"]) }}>{{ $label }}</span>
