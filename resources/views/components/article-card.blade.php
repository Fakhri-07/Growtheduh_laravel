@props(['article'])
@php $category = $article->categories->first(); @endphp
<article class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-soft transition duration-300 hover:-translate-y-1.5 hover:shadow-lift">
    <div class="relative m-3 mb-0 aspect-[16/10] overflow-hidden rounded-xl bg-brand-soft">
        @if ($article->imageUrl())
            <img src="{{ $article->imageUrl() }}" alt="{{ $article->featured_image_alt ?: $article->title }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        @else
            <div aria-hidden="true" class="absolute inset-0 flex items-center justify-center bg-[radial-gradient(circle_at_30%_20%,var(--brand-soft),#ffffff_70%)]">
                <img src="{{ asset('images/leaf-mark.png') }}" alt="" width="64" height="64" class="opacity-40" loading="lazy">
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
            @if ($category)
                <span class="rounded-md border border-brand/20 bg-brand-soft/70 px-2 py-0.5 text-[11px] font-semibold tracking-wide text-brand-dark uppercase">{{ $category->name }}</span>
            @endif
            <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->translatedFormat('j F Y') }}</time>
            <span class="inline-flex items-center gap-1"><x-ui-icon name="clock" class="h-3 w-3" /> {{ $article->readingMinutes() }} menit baca</span>
        </div>
        @if ($article->is_premium)
            <span class="mt-3 inline-flex items-center gap-1 rounded-full bg-sand-soft px-2 py-0.5 text-[11px] font-semibold text-[#8a6d1f]"><x-ui-icon name="crown" class="h-3 w-3" /> Premium</span>
        @endif
        <h3 class="mt-3 font-display text-xl leading-snug font-medium text-ink">
            <a href="{{ route('articles.show', $article) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $article->excerpt }}</p>
        @endif
    </div>
</article>
