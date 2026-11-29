{{--
    Reusable WhatsApp CTA. Shows a safe placeholder (never a broken link)
    when the number is missing or invalid.
--}}
@props(['href' => null, 'label' => 'Konsultasi via WhatsApp', 'variant' => 'primary', 'size' => 'md', 'full' => false])
@php
    $sizes = ['sm' => 'px-4 py-2 text-sm', 'md' => 'px-5 py-2.5 text-sm', 'lg' => 'px-6 py-3.5 text-base'];
    $variants = [
        'primary' => 'bg-brand text-white hover:bg-brand-dark',
        'outline' => 'border border-brand/30 bg-white text-brand-dark hover:border-brand hover:bg-brand-soft',
        'light' => 'bg-white text-brand-dark hover:bg-brand-soft',
    ];
    $base = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition duration-200 active:scale-[0.97] '.($sizes[$size] ?? $sizes['md']).($full ? ' w-full' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }} (membuka WhatsApp di tab baru)"
        {{ $attributes->merge(['class' => $base.' '.($variants[$variant] ?? $variants['primary'])]) }}>
        <x-brand-icon name="whatsapp" :size="$size === 'lg' ? 20 : 18" />
        {{ $label }}
    </a>
@else
    <span aria-disabled="true" title="Nomor WhatsApp belum dikonfigurasi"
        {{ $attributes->merge(['class' => $base.' cursor-not-allowed border border-dashed border-line bg-canvas text-muted']) }}>
        <x-brand-icon name="whatsapp" :size="18" />
        WhatsApp belum tersedia
    </span>
@endif
