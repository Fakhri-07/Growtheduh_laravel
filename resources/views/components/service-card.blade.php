@props(['service'])
<article class="card group relative flex h-full flex-col items-center overflow-hidden p-7 text-center transition duration-300 hover:-translate-y-1.5 hover:border-brand/25 hover:shadow-lift">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 left-1/2 h-32 w-32 -translate-x-1/2 rounded-full bg-brand-soft opacity-0 blur-2xl transition duration-500 group-hover:opacity-100"></div>
    <div class="relative flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-leaf to-brand text-white shadow-[0_10px_24px_-10px_rgb(47_107_79/0.7)] ring-8 ring-brand-soft transition duration-300 group-hover:scale-110 group-hover:-rotate-6">
        <x-ui-icon :name="$service->icon ?: 'leaf'" class="h-[26px] w-[26px]" />
    </div>
    <h3 class="relative mt-6 font-display text-xl leading-snug font-medium text-ink">
        <a href="{{ route('services.show', $service) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $service->title }}</a>
    </h3>
    <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-muted">{{ $service->summary }}</p>
    <span class="relative z-10 mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand">
        Selengkapnya <x-ui-icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
    </span>
</article>
