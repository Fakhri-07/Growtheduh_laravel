{{-- Greeting band at the top of the patient / doctor dashboards. --}}
@props(['eyebrow', 'title', 'description' => null])
<section class="relative overflow-hidden border-b border-line bg-white">
    <div aria-hidden="true" class="anim-breathe pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-brand-soft blur-2xl"></div>
    <x-leaf class="absolute top-10 right-[12%] hidden text-leaf/50 sm:block" :size="30" :rotate="-18" />
    <div class="container-page relative flex flex-col gap-6 py-10 sm:py-14 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl">
            <p class="eyebrow anim-rise">{{ $eyebrow }}</p>
            <h1 class="heading-display anim-rise mt-3 text-3xl leading-tight sm:text-4xl" style="--delay: 100ms">{{ $title }}</h1>
            @if ($description)
                <p class="anim-rise mt-3 text-muted" style="--delay: 200ms">{{ $description }}</p>
            @endif
        </div>
        <form method="post" action="{{ route('logout') }}" class="anim-rise shrink-0" style="--delay: 260ms">
            @csrf
            <button type="submit" class="btn-outline"><x-ui-icon name="log-out" class="h-4 w-4" /> Keluar</button>
        </form>
    </div>
</section>
