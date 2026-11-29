@props(['eyebrow' => null, 'title', 'description' => null])
<section class="relative overflow-hidden border-b border-line bg-white">
    <div aria-hidden="true" class="anim-breathe pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-brand-soft blur-2xl"></div>
    <x-leaf class="absolute top-10 right-[12%] hidden text-leaf/50 sm:block" :size="34" :rotate="-18" />
    <x-leaf class="absolute right-[22%] bottom-8 hidden text-brand/25 md:block" :size="22" :rotate="24" :delay="1800" />
    <div class="container-page relative py-14 sm:py-20">
        <div class="max-w-2xl">
            @if ($eyebrow)
                <p class="eyebrow anim-rise">{{ $eyebrow }}</p>
            @endif
            <h1 class="heading-display anim-rise mt-3 text-3xl leading-tight sm:text-5xl" style="--delay: 100ms">{{ $title }}</h1>
            @if ($description)
                <p class="anim-rise mt-4 text-base leading-relaxed text-muted sm:text-lg" style="--delay: 220ms">{{ $description }}</p>
            @endif
        </div>
        @if (trim($slot))
            <div class="anim-rise mt-8" style="--delay: 340ms">{{ $slot }}</div>
        @endif
    </div>
</section>
