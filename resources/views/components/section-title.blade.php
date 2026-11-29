@props(['eyebrow', 'title', 'id', 'href' => null, 'linkLabel' => null, 'center' => false])
<div data-reveal {{ $attributes->merge(['class' => $center ? 'text-center' : 'flex flex-wrap items-end justify-between gap-4']) }}>
    <div>
        <p class="text-xs font-semibold tracking-[0.22em] text-brand uppercase">{{ $eyebrow }}</p>
        <h2 id="{{ $id }}" class="heading-display mt-2 text-3xl sm:text-4xl">{{ $title }}</h2>
        {{ $slot }}
    </div>
    @if ($href)
        <a href="{{ $href }}" class="group inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold text-ink shadow-soft transition hover:border-brand hover:text-brand">
            {{ $linkLabel }} <x-ui-icon name="arrow-right" class="h-[15px] w-[15px] transition-transform group-hover:translate-x-0.5" />
        </a>
    @endif
</div>
