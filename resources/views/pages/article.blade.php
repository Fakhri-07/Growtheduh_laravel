@php
    $url = route('articles.show', $article);
    $authorName = $article->authorLabel($settings);
    $jsonLd = array_filter(['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $article->title, 'description' => $article->excerpt,
        'image' => $article->imageUrl(), 'datePublished' => $article->published_at?->toIso8601String(), 'dateModified' => $article->updated_at?->toIso8601String(),
        'author' => ['@type' => $article->author ? 'Person' : 'Organization', 'name' => $authorName],
        'publisher' => ['@type' => 'Organization', 'name' => $settings->brand_name, 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo-growtheduh.png')]],
        'mainEntityOfPage' => $url]);
    $share = [
        ['label' => 'WhatsApp', 'href' => 'https://wa.me/?text='.rawurlencode($article->title.' — '.$url), 'brand' => 'whatsapp'],
        ['label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url), 'brand' => 'linkedin'],
    ];
@endphp
<x-layouts.site :title="$article->seo_title ?: $article->title" :description="$article->metaDescription()" og-type="article" :og-image="$article->imageUrl()">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <div class="reading-progress" aria-hidden="true"></div>

    <article>
        <header class="border-b border-line bg-white">
            <div class="container-page anim-rise max-w-3xl py-12 sm:py-16">
                <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke artikel</a>
                @if ($article->categories->isNotEmpty())
                    <ul class="mt-8 flex flex-wrap gap-2">
                        @foreach ($article->categories as $c)
                            <li><a href="{{ route('articles.index', ['kategori' => $c->slug]) }}" class="rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-dark hover:bg-brand hover:text-white">{{ $c->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
                <h1 class="heading-display mt-5 text-3xl leading-tight sm:text-5xl">{{ $article->title }}</h1>
                @if ($article->excerpt)<p class="mt-5 text-lg leading-relaxed text-muted">{{ $article->excerpt }}</p>@endif
                <p class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
                    <span>Oleh <span class="font-medium text-ink">{{ $authorName }}</span></span>
                    <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->translatedFormat('j F Y') }}</time>
                    <span class="inline-flex items-center gap-1"><x-ui-icon name="clock" class="h-3.5 w-3.5" /> {{ $article->readingMinutes() }} menit baca</span>
                </p>
            </div>
        </header>

        @if ($article->imageUrl())
            <div class="container-page max-w-4xl pt-10">
                <img src="{{ $article->imageUrl() }}" alt="{{ $article->featured_image_alt ?: $article->title }}" class="aspect-[16/9] w-full rounded-3xl object-cover">
            </div>
        @endif

        <div class="container-page max-w-3xl py-12">
            @if ($locked)
                {{-- Premium-only: the full text is never sent to non-entitled visitors. --}}
                @if ($article->excerpt)
                    <p class="text-lg leading-relaxed text-ink/80">{{ $article->excerpt }}</p>
                @endif
                <div class="mt-8 rounded-3xl border border-bud/30 bg-gradient-to-br from-[#fff8ec] to-white p-8 text-center">
                    <x-membership-badge :level="\App\Enums\Membership\MembershipLevel::Premium" />
                    <p class="heading-display mt-4 text-2xl">Artikel khusus member Premium</p>
                    <p class="mx-auto mt-2 max-w-md text-sm text-muted">Materi edukasi eksklusif ini dapat dibaca lengkap oleh member Premium GROWTHEDUH.</p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        @auth
                            @if (auth()->user()->isPatient())
                                <a href="{{ route('patient.membership.index') }}" class="btn-primary"><x-ui-icon name="crown" class="h-4 w-4" /> Lihat membership Premium</a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn-primary"><x-ui-icon name="log-in" class="h-4 w-4" /> Masuk</a>
                            <a href="{{ route('register') }}" class="btn-outline">Daftar sebagai pasien</a>
                        @endauth
                    </div>
                </div>
            @else
                <div class="prose-growth">{!! $article->contentHtml() !!}</div>
            @endif

            <div class="mt-12 space-y-6 border-t border-line pt-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-sm font-medium text-muted">Bagikan:</span>
                    @foreach ($share as $s)
                        <a href="{{ $s['href'] }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke {{ $s['label'] }} (tab baru)" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line bg-white text-brand-dark transition-colors hover:border-brand hover:bg-brand-soft"><x-brand-icon :name="$s['brand']" :size="16" /></a>
                    @endforeach
                    <button type="button" data-copy="{{ $url }}" aria-label="Salin tautan artikel" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line bg-white text-brand-dark transition-colors hover:border-brand hover:bg-brand-soft"><x-ui-icon name="link-2" class="h-4 w-4" /></button>
                    <span data-copy-status role="status" aria-live="polite" class="text-xs text-brand"></span>
                </div>
                <aside class="flex gap-3 rounded-2xl border border-line bg-canvas p-5 text-sm leading-relaxed text-muted">
                    <x-ui-icon name="info" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />
                    <p>Konten ini bersifat edukatif dan tidak menggantikan konsultasi, diagnosis, maupun penanganan oleh tenaga profesional. Jika Anda membutuhkan bantuan, silakan berkonsultasi secara langsung.</p>
                </aside>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="border-t border-line bg-white py-16" aria-labelledby="artikel-terkait">
            <div class="container-page">
                <h2 id="artikel-terkait" class="heading-display text-2xl sm:text-3xl">Artikel terkait</h2>
                <div data-stagger class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $a)<x-article-card :article="$a" />@endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
