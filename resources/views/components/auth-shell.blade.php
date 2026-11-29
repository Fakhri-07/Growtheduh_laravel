{{--
    Two-panel card for login / register / password pages, inside the normal
    site layout so the sidebar, navbar and footer stay in place.
--}}
@props(['title', 'heading', 'intro' => null, 'badge' => 'Akun GROWTHEDUH', 'badgeIcon' => 'leaf', 'points' => []])
<x-layouts.site :title="$title" :noindex="true">
    <section class="relative overflow-hidden py-10 sm:py-16">
        <div aria-hidden="true" class="anim-breathe pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-brand-soft blur-2xl"></div>
        <div class="container-page relative">
            <div class="anim-rise mx-auto grid max-w-5xl overflow-hidden rounded-[2rem] border border-line bg-white shadow-lift lg:grid-cols-[0.9fr_1.1fr]">
                {{-- Brand panel --}}
                <div class="relative overflow-hidden bg-gradient-to-br from-brand via-brand to-brand-dark p-8 text-white sm:p-10">
                    <div aria-hidden="true" class="anim-breathe absolute -right-16 -bottom-16 h-56 w-56 rounded-full bg-leaf/25 blur-3xl"></div>
                    <x-leaf class="absolute top-8 right-8 hidden text-white/20 sm:block" :size="30" :rotate="-18" />
                    <div class="relative">
                        <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-[0.14em] uppercase ring-1 ring-white/15">
                            <x-ui-icon :name="$badgeIcon" class="h-3.5 w-3.5" />
                            {{ $badge }}
                        </p>
                        <h1 class="mt-5 font-display text-3xl leading-tight sm:text-4xl">{{ $heading }}</h1>
                        @if ($intro)
                            <p class="mt-3 text-sm leading-relaxed text-white/75 sm:text-base">{{ $intro }}</p>
                        @endif
                        @if ($points)
                            <ul class="mt-8 hidden space-y-3 text-sm text-white/85 lg:block">
                                @foreach ($points as $point)
                                    <li class="flex items-start gap-3">
                                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15"><x-ui-icon name="check" class="h-3 w-3" /></span>
                                        {{ $point }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                {{-- Form panel --}}
                <div class="p-6 sm:p-10">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
