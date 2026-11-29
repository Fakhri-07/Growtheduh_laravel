@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)->values();
        $box = 'inline-flex h-10 w-10 items-center justify-center rounded-full border border-line bg-white';
    @endphp
    <nav aria-label="Navigasi halaman" class="mt-12 flex items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="{{ $box }} text-muted/50" aria-hidden="true"><x-ui-icon name="chevron-left" class="h-[18px] w-[18px]" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $box }} text-ink hover:bg-brand-soft"><x-ui-icon name="chevron-left" class="h-[18px] w-[18px]" /></a>
        @endif
        @foreach ($pages as $i => $p)
            @if ($i > 0 && $p - $pages[$i - 1] > 1)<span class="px-1 text-muted">…</span>@endif
            <a href="{{ $paginator->url($p) }}" @if ($p === $current) aria-current="page" @endif
                class="inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-semibold transition-colors {{ $p === $current ? 'bg-brand text-white' : 'border border-line bg-white text-ink hover:bg-brand-soft' }}">{{ $p }}</a>
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $box }} text-ink hover:bg-brand-soft"><x-ui-icon name="chevron-right" class="h-[18px] w-[18px]" /></a>
        @else
            <span class="{{ $box }} text-muted/50" aria-hidden="true"><x-ui-icon name="chevron-right" class="h-[18px] w-[18px]" /></span>
        @endif
    </nav>
@endif
