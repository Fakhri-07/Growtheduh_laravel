{{-- Slow continuous ribbon of service names; duplicate copy hidden from screen readers. --}}
@props(['items'])
@php $list = count($items) < 8 ? [...$items, ...$items] : $items; @endphp
<section aria-label="Daftar layanan" class="marquee relative overflow-hidden bg-brand-dark py-6">
    <div class="pointer-events-none absolute inset-y-0 left-0 z-10 w-16 bg-gradient-to-r from-brand-dark to-transparent"></div>
    <div class="pointer-events-none absolute inset-y-0 right-0 z-10 w-16 bg-gradient-to-l from-brand-dark to-transparent"></div>
    <div class="marquee-track flex w-max">
        @foreach ([false, true] as $hidden)
            <ul class="flex shrink-0 items-center" @if ($hidden) aria-hidden="true" @endif>
                @foreach ($list as $item)
                    <li class="flex items-center gap-6 px-6 whitespace-nowrap">
                        <span class="font-display text-xl text-white/90 sm:text-2xl">{{ $item }}</span>
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" class="text-leaf" fill="currentColor"><path d="M12 2c.6 4.6 2.9 7.4 8 8-5.1.6-7.4 3.4-8 8-.6-4.6-2.9-7.4-8-8 5.1-.6 7.4-3.4 8-8Z" /></svg>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>
</section>
