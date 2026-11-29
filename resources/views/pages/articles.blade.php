<x-layouts.site title="Artikel" description="Artikel edukatif GROWTHEDUH seputar kesehatan mental, tumbuh kembang anak, parenting, pengembangan diri, hubungan dan keluarga, serta pendidikan dan karir.">
    <x-page-header eyebrow="Artikel" title="Bacaan untuk bertumbuh" description="Artikel edukatif yang disusun dan ditinjau oleh tim GROWTHEDUH. Konten bersifat edukatif dan tidak menggantikan konsultasi profesional." />

    <section class="py-12 sm:py-16">
        <div class="container-page">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <nav aria-label="Kategori artikel" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
                    <ul class="flex w-max gap-2 lg:w-auto lg:flex-wrap">
                        @php $chip = fn ($active) => 'inline-flex rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors '.($active ? 'bg-brand text-white' : 'border border-line bg-white text-ink/75 hover:border-brand hover:text-brand-dark'); @endphp
                        <li><a href="{{ route('articles.index', array_filter(['q' => $q])) }}" class="{{ $chip(! $activeCategory) }}" @if (! $activeCategory) aria-current="page" @endif>Semua</a></li>
                        @foreach ($categories as $c)
                            @php $isActive = $activeCategory?->id === $c->id; @endphp
                            <li><a href="{{ route('articles.index', array_filter(['kategori' => $c->slug, 'q' => $q])) }}" class="{{ $chip($isActive) }}" @if ($isActive) aria-current="page" @endif>{{ $c->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                <form action="{{ route('articles.index') }}" method="get" role="search" class="relative w-full lg:w-80">
                    @if ($activeCategory)<input type="hidden" name="kategori" value="{{ $activeCategory->slug }}">@endif
                    <label for="cari-artikel" class="sr-only">Cari artikel</label>
                    <x-ui-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 h-[18px] w-[18px] -translate-y-1/2 text-muted" />
                    <input id="cari-artikel" type="search" name="q" value="{{ $q }}" placeholder="Cari artikel…" maxlength="80" class="input rounded-full pl-10">
                </form>
            </div>

            @if ($filtered)
                <p class="mt-8 text-sm text-muted" role="status">
                    {{ $articles->total() }} artikel ditemukan
                    @if ($q) untuk “<span class="font-medium text-ink">{{ $q }}</span>”@endif
                    @if ($activeCategory) dalam kategori <span class="font-medium text-ink">{{ $activeCategory->name }}</span>@endif.
                    <a href="{{ route('articles.index') }}" class="font-medium text-brand underline-offset-4 hover:underline">Reset filter</a>
                </p>
            @endif

            @if ($featured)
                <article data-reveal class="group relative mt-10 grid overflow-hidden rounded-3xl border border-line bg-white shadow-soft transition duration-300 hover:shadow-lift md:grid-cols-2">
                    <div class="relative aspect-[16/10] bg-brand-soft md:aspect-auto md:min-h-80">
                        @if ($featured->imageUrl())
                            <img src="{{ $featured->imageUrl() }}" alt="{{ $featured->featured_image_alt ?: $featured->title }}" class="absolute inset-0 h-full w-full object-cover">
                        @endif
                    </div>
                    <div class="flex flex-col justify-center p-7 sm:p-10">
                        <p class="eyebrow">Artikel Pilihan</p>
                        <h2 class="heading-display mt-4 text-2xl leading-snug sm:text-3xl"><a href="{{ route('articles.show', $featured) }}" class="after:absolute after:inset-0">{{ $featured->title }}</a></h2>
                        @if ($featured->excerpt)<p class="mt-4 leading-relaxed text-muted">{{ $featured->excerpt }}</p>@endif
                        <p class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                            @if ($featured->categories->first())<span class="font-medium text-brand">{{ $featured->categories->first()->name }}</span>@endif
                            <time datetime="{{ $featured->published_at?->toIso8601String() }}">{{ $featured->published_at?->translatedFormat('j F Y') }}</time>
                            <span class="inline-flex items-center gap-1"><x-ui-icon name="clock" class="h-3.5 w-3.5" /> {{ $featured->readingMinutes() }} menit baca</span>
                        </p>
                    </div>
                </article>
            @endif

            @php $list = $featured ? $articles->getCollection()->reject(fn ($a) => $a->id === $featured->id) : $articles->getCollection(); @endphp
            @if ($list->isNotEmpty())
                <div data-stagger class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($list as $article)<x-article-card :article="$article" />@endforeach
                </div>
            @elseif (! $featured)
                <x-empty-state class="mt-10" icon="book-open"
                    :title="$filtered ? 'Artikel tidak ditemukan' : 'Artikel edukatif segera hadir'"
                    :description="$filtered ? 'Coba kata kunci lain atau pilih kategori yang berbeda.' : 'Tim GROWTHEDUH sedang menyiapkan artikel yang bermanfaat untuk Anda.'" />
            @endif

            @include('partials.pagination', ['paginator' => $articles])
        </div>
    </section>
</x-layouts.site>
