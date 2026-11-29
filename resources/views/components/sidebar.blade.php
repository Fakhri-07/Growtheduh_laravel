{{-- Desktop (lg+) sidebar: brand, icon navigation, consultation card, socials. --}}
@props(['waUrl' => null])
<aside class="sticky top-4 hidden h-[calc(100dvh-2rem)] w-72 shrink-0 flex-col overflow-hidden rounded-[2rem] border border-line bg-white shadow-soft lg:flex">
    {{-- Subtle topographic contour lines --}}
    <svg aria-hidden="true" viewBox="0 0 300 300" class="anim-breathe pointer-events-none absolute -right-24 -bottom-24 h-[360px] w-[360px] text-brand/[0.09]" fill="none" stroke="currentColor" stroke-width="1.2">
        @foreach (range(0, 7) as $i)
            <path d="M {{ 130 - $i * 16 }} 150 C {{ 130 - $i * 16 }} {{ 95 - $i * 12 }}, {{ 205 + $i * 10 }} {{ 80 - $i * 16 }}, {{ 212 + $i * 14 }} {{ 140 - $i * 4 }} S {{ 180 + $i * 6 }} {{ 225 + $i * 14 }}, {{ 140 - $i * 4 }} {{ 212 + $i * 12 }} S {{ 130 - $i * 16 }} {{ 190 + $i * 4 }}, {{ 130 - $i * 16 }} 150 Z" />
        @endforeach
    </svg>

    <div class="relative flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain px-5 pt-7 pb-6 [scrollbar-width:thin] [@media(max-height:820px)]:pt-5 [@media(max-height:820px)]:pb-4">
        <div class="shrink-0 px-2">
            <a href="{{ route('home') }}" aria-label="{{ $settings->brand_name }} — kembali ke beranda" class="inline-flex">
                <img src="{{ $settings->logoUrl() }}" alt="Logo {{ $settings->brand_name }}" width="112" height="64" class="h-16 w-auto [@media(max-height:820px)]:h-12">
            </a>
            <p class="mt-2 text-xs font-medium tracking-wide text-muted [@media(max-height:820px)]:hidden">Psikologi &amp; Pengembangan Diri</p>
        </div>

        <nav aria-label="Navigasi utama" class="mt-8 shrink-0 [@media(max-height:820px)]:mt-5">
            <ul class="space-y-1">
                @foreach (\App\Support\Nav::links() as $link)
                    @php $active = \App\Support\Nav::active($link['route']); @endphp
                    <li>
                        <a href="{{ route($link['route']) }}" @if ($active) aria-current="page" @endif
                            class="group relative flex items-center gap-3.5 rounded-2xl px-4 py-3 text-[15px] font-medium transition duration-200 [@media(max-height:820px)]:py-2.5 [@media(max-height:700px)]:py-2 {{ $active ? 'bg-gradient-to-r from-brand-soft to-white text-brand-dark shadow-soft ring-1 ring-brand/10' : 'text-ink/65 hover:bg-canvas hover:text-ink' }}">
                            @if ($active)
                                <span aria-hidden="true" class="absolute top-1/2 left-0 h-6 w-1 -translate-y-1/2 rounded-r-full bg-brand"></span>
                            @endif
                            <x-site-icon :name="$link['icon']" class="h-5 w-5 transition-transform duration-200 group-hover:scale-110 {{ $active ? 'text-brand' : 'text-ink/45' }}" />
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="relative mt-8 shrink-0 overflow-hidden rounded-3xl bg-gradient-to-br from-brand via-brand to-brand-dark p-5 text-white shadow-lift [@media(max-height:820px)]:mt-5 [@media(max-height:820px)]:p-4">
            <div aria-hidden="true" class="anim-breathe absolute -top-10 -right-10 h-28 w-28 rounded-full bg-leaf/30 blur-2xl"></div>
            <p class="relative font-display text-lg leading-snug">Siap untuk bertumbuh?</p>
            <p class="relative mt-1.5 text-sm leading-relaxed text-white/75 [@media(max-height:700px)]:hidden">Ceritakan kebutuhan Anda, admin kami siap membantu.</p>
            @if ($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="group relative mt-4 flex items-center justify-between rounded-2xl bg-white px-4 py-2.5 text-sm font-semibold text-brand-dark transition hover:bg-brand-soft">
                    <span class="flex items-center gap-2"><x-brand-icon name="whatsapp" :size="16" /> Konsultasi</span>
                    <x-ui-icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                </a>
            @else
                <p class="relative mt-4 text-xs text-white/70">Nomor WhatsApp belum dikonfigurasi.</p>
            @endif
        </div>

        <div class="mt-auto shrink-0 pt-8 [@media(max-height:820px)]:pt-5">
            <p class="px-2 text-[11px] font-semibold tracking-[0.18em] text-muted uppercase">Ikuti Kami</p>
            <x-social-links class="mt-3 px-1" />
        </div>
    </div>
</aside>
