@props(['tone' => 'light'])
@php
    $cls = $tone === 'light'
        ? 'border border-line bg-white text-brand-dark hover:border-brand hover:bg-brand-soft'
        : 'bg-white/10 text-white hover:bg-white/20';
@endphp
<ul {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @foreach ($settings->socials() as $s)
        <li>
            <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['label'] }} {{ $settings->brand_name }} (tab baru)"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full transition-colors {{ $cls }}">
                <x-brand-icon :name="$s['key']" :size="18" />
            </a>
        </li>
    @endforeach
    @if ($settings->email)
        <li>
            <a href="mailto:{{ $settings->email }}" aria-label="Kirim email ke {{ $settings->email }}"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full transition-colors {{ $cls }}">
                <x-ui-icon name="mail" class="h-[18px] w-[18px]" />
            </a>
        </li>
    @endif
</ul>
