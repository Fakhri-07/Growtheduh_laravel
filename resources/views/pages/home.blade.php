@php
    $brand = $settings->brand_name;
    $upper = mb_strtoupper($brand);
    $brandParts = (str_starts_with($upper, 'GROWTH') && mb_strlen($brand) > 6) ? [mb_substr($brand, 0, 6), mb_substr($brand, 6)] : [$brand];
    $audiences = ['Anak & ABK', 'Remaja', 'Dewasa', 'Pasangan & Keluarga', 'Sekolah & Organisasi'];
    $approach = \App\Support\Content::approach();
    $highlights = [
        ['icon' => 'services', 'value' => (string) $services->count(), 'label' => 'Layanan Psikologi'],
        ['icon' => 'format', 'value' => 'Online & Offline', 'label' => 'Format Sesi Fleksibel'],
        ['icon' => 'ages', 'value' => 'Anak – Dewasa', 'label' => 'Pendampingan Lintas Usia'],
        $stats['count'] > 0
            ? ['icon' => 'rating', 'value' => number_format($stats['average'], 1).' / 5', 'label' => 'Dari '.$stats['count'].' ulasan klien']
            : ['icon' => 'privacy', 'value' => 'Konfidensial', 'label' => 'Privasi Klien Terjaga'],
    ];
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'ProfessionalService',
        'name' => $brand,
        'description' => $settings->hero_description,
        'url' => url('/'),
        'logo' => asset('images/logo-growtheduh.png'),
        'email' => $settings->email,
        'address' => $settings->address,
        'areaServed' => 'ID',
        'sameAs' => array_values(array_filter([$settings->instagram_url, $settings->tiktok_url, $settings->linkedin_url])),
        'aggregateRating' => $stats['count'] > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => $stats['average'], 'reviewCount' => $stats['count'], 'bestRating' => 5, 'worstRating' => 1] : null,
    ]);
@endphp
<x-layouts.site>
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    {{-- ============================== HERO --}}
    <section class="relative overflow-hidden bg-white">
        <div aria-hidden="true" class="anim-breathe pointer-events-none absolute -top-32 -left-32 h-80 w-80 rounded-full bg-brand-soft/70 blur-3xl"></div>
        <x-leaf class="absolute top-14 left-[44%] hidden text-leaf/60 lg:block" :size="28" :rotate="-20" />
        <x-leaf class="absolute bottom-16 left-[4%] hidden text-brand/15 md:block" :size="44" :rotate="30" :delay="1500" :duration="9000" />

        <div class="container-page relative grid items-center gap-14 py-14 sm:py-16 lg:grid-cols-12 lg:gap-6 lg:py-20">
            <div class="lg:col-span-7">
                <p class="anim-rise text-xs font-semibold tracking-[0.22em] text-brand uppercase">Halo, selamat datang di</p>

                {{-- Brand wordmark: "GROWTH" deep green, "EDUH" leaf gradient --}}
                <p aria-label="{{ $brand }}" class="mt-4 font-display text-[2.6rem] leading-[1.05] font-semibold tracking-tight text-ink uppercase sm:text-6xl xl:text-[4.4rem]">
                    {{-- Kept on one line: whitespace between the spans would render as a space. --}}
                    @foreach ($brandParts as $i => $part)<span aria-hidden="true" class="word-rise {{ $i > 0 ? 'bg-gradient-to-r from-brand to-leaf bg-clip-text text-transparent' : 'text-brand-dark' }}" style="--i: {{ $i }}">{{ $part }}</span>@endforeach
                </p>

                <h1 class="anim-rise mt-6 max-w-xl font-display text-2xl leading-snug text-ink/90 sm:text-3xl" style="--delay: 500ms">{{ $settings->hero_headline }}</h1>
                @if ($settings->hero_description)
                    <p class="anim-rise mt-5 max-w-xl leading-relaxed text-muted" style="--delay: 650ms">{{ $settings->hero_description }}</p>
                @endif

                <div class="anim-rise mt-8 flex flex-wrap items-center gap-4" style="--delay: 800ms">
                    <a href="{{ route('services.index') }}" class="btn-primary group bg-gradient-to-r from-brand to-brand-dark px-6 py-3.5 text-base shadow-lift">
                        Kenali Layanan Kami <x-ui-icon name="arrow-right" class="h-[18px] w-[18px] transition-transform group-hover:translate-x-1" />
                    </a>
                    <a href="{{ route('contact') }}" class="group inline-flex items-center gap-3 text-sm font-semibold text-ink">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full border border-line bg-white text-brand shadow-soft transition group-hover:border-brand group-hover:bg-brand group-hover:text-white"><x-site-icon name="contact" class="h-[18px] w-[18px]" /></span>
                        Hubungi Kami
                    </a>
                </div>

                <div class="anim-rise mt-10" style="--delay: 950ms">
                    <p class="text-xs font-medium text-muted">Pendampingan untuk</p>
                    <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
                        @foreach ($audiences as $a)
                            <li class="flex items-center gap-1.5 text-sm font-semibold text-ink/55"><x-site-icon name="check" class="h-4 w-4 text-brand/70" /> {{ $a }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Portrait with glow, orbit and floating cards --}}
            <div class="relative mx-auto w-full max-w-[22rem] lg:col-span-5 lg:max-w-none">
                <div aria-hidden="true" class="anim-fade absolute top-1/2 left-1/2 aspect-square w-[115%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle,var(--brand-soft)_0%,rgb(234_244_236/0.5)_45%,transparent_70%)]"></div>
                <svg aria-hidden="true" viewBox="0 0 200 200" class="orbit pointer-events-none absolute top-1/2 left-1/2 w-[108%] -translate-x-1/2 -translate-y-1/2 text-brand/25">
                    <circle cx="100" cy="100" r="96" fill="none" stroke="currentColor" stroke-width="0.6" stroke-dasharray="2 5" />
                    <circle cx="100" cy="4" r="2.6" class="fill-leaf" />
                    <circle cx="196" cy="100" r="2" class="fill-bud" />
                </svg>

                <div class="anim-arch relative mx-auto aspect-[4/5] w-[86%] overflow-hidden rounded-t-[999px] rounded-b-[2.5rem] border-[6px] border-white bg-brand-soft shadow-lift">
                    @if ($profile?->portraitUrl())
                        <img src="{{ $profile->portraitUrl() }}" alt="Foto {{ $profile->full_name }}" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover object-top">
                    @endif
                </div>

                <div class="absolute -bottom-4 -left-2 sm:left-0">
                    <div class="anim-rise" style="--delay: 1300ms">
                        <div class="anim-float max-w-[17rem] rounded-2xl border border-line bg-white/95 px-4 py-3 shadow-lift backdrop-blur" style="--dur: 8s">
                            <p class="font-display text-sm leading-snug font-medium text-ink">{{ $profile?->full_name ?? $brand }}{{ $profile?->professional_title ? ',' : '' }}</p>
                            <p class="mt-0.5 text-xs leading-snug text-brand">{{ $profile?->professional_title ?: $brand }}</p>
                        </div>
                    </div>
                </div>
                <div class="absolute top-[18%] -right-1 sm:right-0">
                    <div class="anim-rise" style="--delay: 1450ms">
                        <div class="anim-float rounded-2xl bg-gradient-to-br from-brand to-brand-dark px-5 py-4 text-center text-white shadow-lift" style="--dur: 9s; --delay: 600ms">
                            <p class="font-display text-3xl leading-none">{{ $services->count() }}</p>
                            <p class="mt-1 text-[11px] leading-tight text-white/80">Layanan<br>Psikologi</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($services->isNotEmpty())
        <x-marquee :items="$services->pluck('title')->all()" />
    @endif

    {{-- ============================== SERVICES --}}
    <section class="py-16 sm:py-24" aria-labelledby="layanan">
        <div class="container-page">
            <x-section-title eyebrow="Apa yang kami lakukan" title="Layanan Kami" id="layanan" :href="route('services.index')" link-label="Semua layanan" />
            @if ($services->isNotEmpty())
                <div data-stagger class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($services as $service)
                        <x-service-card :service="$service" />
                    @endforeach
                </div>
            @else
                <x-empty-state class="mt-10" title="Informasi layanan segera hadir" />
            @endif
        </div>
    </section>

    {{-- ============================== ABOUT / WHY US --}}
    <section class="pb-16 sm:pb-24" aria-labelledby="tentang">
        <div class="container-page grid gap-6 lg:grid-cols-12">
            <div data-reveal class="card relative overflow-hidden p-8 lg:col-span-5">
                <x-leaf class="absolute -right-3 -bottom-4 text-brand-soft" :size="110" :rotate="-30" :duration="11000" />
                <p class="text-xs font-semibold tracking-[0.22em] text-brand uppercase">Tentang {{ $brand }}</p>
                <h2 id="tentang" class="heading-display mt-2 text-3xl">Ruang yang hangat untuk bertumbuh.</h2>
                @if ($settings->about_intro)<p class="relative mt-4 leading-relaxed text-muted">{{ $settings->about_intro }}</p>@endif
                @if ($settings->vision)
                    <blockquote class="relative mt-6 border-l-2 border-sand pl-4 font-display text-lg leading-snug text-ink">“{{ $settings->vision }}”</blockquote>
                @endif
                <a href="{{ route('about') }}" class="btn-outline relative mt-7">Selengkapnya <x-ui-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            <div class="lg:col-span-7">
                <p data-reveal class="text-xs font-semibold tracking-[0.22em] text-brand uppercase">Mengapa {{ $brand }}</p>
                <ul data-stagger class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($approach as $i => $item)
                        <li class="card group flex gap-4 p-5 transition duration-300 hover:-translate-y-1 hover:shadow-lift {{ $loop->last && count($approach) % 2 === 1 ? 'sm:col-span-2' : '' }}">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-leaf to-brand text-white transition duration-300 group-hover:scale-110"><x-ui-icon :name="$item['icon']" class="h-5 w-5" /></span>
                            <span>
                                <span class="block font-semibold text-ink">{{ $item['title'] }}</span>
                                <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $item['text'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- ============================== TEAM (only when there is more than the hero profile) --}}
    @if ($team->count() > 1)
        <section class="pb-16 sm:pb-24" aria-labelledby="tim">
            <div class="container-page">
                <x-section-title eyebrow="Tim profesional" title="Kenali Tim Kami" id="tim" :href="route('team.index')" link-label="Lihat semua" />
                <div data-stagger class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($team->take(3) as $member)
                        <x-team-card :member="$member" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================== ARTICLES --}}
    <section class="pb-16 sm:pb-24" aria-labelledby="artikel">
        <div class="container-page">
            <x-section-title eyebrow="Bacaan untuk bertumbuh" title="Artikel Terbaru" id="artikel" :href="route('articles.index')" link-label="Semua artikel" />
            @if ($articles->isNotEmpty())
                <div data-stagger class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($articles as $article)
                        <x-article-card :article="$article" />
                    @endforeach
                </div>
            @else
                <x-empty-state class="mt-10" icon="book-open" title="Artikel edukatif segera hadir" description="Tim GROWTHEDUH sedang menyiapkan artikel yang bermanfaat untuk Anda." />
            @endif
        </div>
    </section>

    {{-- ============================== HIGHLIGHTS --}}
    <section class="pb-16 sm:pb-24">
        <div class="container-page">
            <section aria-label="Sorotan {{ $brand }}" data-reveal class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-brand via-[#3b7d5a] to-brand-dark px-6 py-8 text-white shadow-lift sm:px-10">
                <div aria-hidden="true" class="anim-breathe absolute -top-16 left-1/3 h-40 w-40 rounded-full bg-leaf/25 blur-3xl"></div>
                <div aria-hidden="true" class="anim-breathe absolute -right-10 -bottom-20 h-48 w-48 rounded-full bg-white/10 blur-3xl"></div>
                <dl data-stagger class="relative grid gap-6 sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-white/15">
                    @foreach ($highlights as $h)
                        <div class="flex items-center gap-3.5 lg:px-5 lg:first:pl-0">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/25"><x-site-icon :name="$h['icon']" class="h-[22px] w-[22px]" /></div>
                            <div class="min-w-0">
                                <dt class="sr-only">{{ $h['label'] }}</dt>
                                <dd class="font-display text-xl leading-tight xl:text-2xl">{{ $h['value'] }}</dd>
                                <dd class="text-sm text-white/75">{{ $h['label'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </section>

    {{-- ============================== TESTIMONIALS --}}
    <section class="pb-16 sm:pb-24" aria-labelledby="ulasan">
        <div class="container-page">
            <x-section-title eyebrow="Ulasan" title="Apa Kata Mereka" id="ulasan" :center="true">
                @if ($stats['count'] > 0)
                    <p class="mt-3 inline-flex items-center gap-2 text-sm text-muted"><x-star-rating :value="$stats['average']" /> {{ number_format($stats['average'], 1) }} dari {{ $stats['count'] }} ulasan</p>
                @endif
            </x-section-title>
            <div class="mt-10">
                @if ($testimonials->isNotEmpty())
                    <div data-carousel role="region" aria-roledescription="carousel" aria-label="Ulasan klien" class="flex items-center gap-3">
                        <button type="button" data-carousel-prev aria-label="Sebelumnya" class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line bg-white text-ink shadow-soft transition hover:border-brand hover:bg-brand hover:text-white disabled:pointer-events-none disabled:opacity-35 sm:inline-flex"><x-ui-icon name="arrow-left" class="h-[18px] w-[18px]" /></button>
                        <div data-carousel-track class="-my-4 flex min-w-0 flex-1 snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth py-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            @foreach ($testimonials as $t)
                                <div class="w-[85%] shrink-0 snap-start sm:w-[calc(50%-10px)] xl:w-[calc(33.333%-14px)]"><x-testimonial-card :testimonial="$t" /></div>
                            @endforeach
                        </div>
                        <button type="button" data-carousel-next aria-label="Berikutnya" class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-full border border-line bg-white text-ink shadow-soft transition hover:border-brand hover:bg-brand hover:text-white disabled:pointer-events-none disabled:opacity-35 sm:inline-flex"><x-ui-icon name="arrow-right" class="h-[18px] w-[18px]" /></button>
                    </div>
                @else
                    <x-empty-state icon="message-square-quote" title="Belum ada ulasan yang dipublikasikan" description="Ulasan ditampilkan setelah ditinjau oleh tim GROWTHEDUH." />
                @endif
            </div>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('reviews.index') }}#tulis-ulasan" class="btn-primary"><x-ui-icon name="pen-line" class="h-4 w-4" /> Tulis Ulasan</a>
                @if ($testimonials->isNotEmpty())
                    <a href="{{ route('reviews.index') }}" class="btn-outline">Lihat semua ulasan</a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============================== FAQ --}}
    @if ($faqs->isNotEmpty())
        <section class="pb-16 sm:pb-24" aria-labelledby="faq">
            <div class="container-page grid gap-10 lg:grid-cols-12">
                <div data-reveal class="lg:col-span-4">
                    <p class="text-xs font-semibold tracking-[0.22em] text-brand uppercase">FAQ</p>
                    <h2 id="faq" class="heading-display mt-2 text-3xl">Pertanyaan yang sering diajukan</h2>
                    <p class="mt-3 text-muted">Belum menemukan jawaban? Hubungi admin kami melalui WhatsApp.</p>
                </div>
                <div class="lg:col-span-8"><x-faq-list :faqs="$faqs" /></div>
            </div>
        </section>
    @endif

    {{-- ============================== CONTACT --}}
    <section class="pb-16 sm:pb-24" aria-labelledby="kontak">
        <div class="container-page space-y-8">
            <x-contact-panel />
            <x-emergency-notice />
        </div>
    </section>
</x-layouts.site>
