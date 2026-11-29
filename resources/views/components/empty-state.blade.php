@props(['title', 'description' => null, 'icon' => null])
<div data-reveal {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center']) }}>
    @if ($icon)
        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-brand-soft text-brand"><x-ui-icon :name="$icon" class="h-[22px] w-[22px]" /></div>
    @endif
    <p class="font-display text-xl text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-2 max-w-md text-sm leading-relaxed text-muted">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
