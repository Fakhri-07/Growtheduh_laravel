@props(['member'])
<article class="card group relative flex h-full flex-col overflow-hidden transition duration-300 hover:-translate-y-1.5 hover:shadow-lift">
    <div class="relative aspect-[4/5] overflow-hidden bg-brand-soft">
        @if ($member->portraitUrl())
            <img src="{{ $member->portraitUrl() }}" alt="Foto {{ $member->full_name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-[1.02]">
        @else
            <div class="flex h-full items-center justify-center text-brand/50"><x-ui-icon name="user-round" class="h-16 w-16" /></div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <h3 class="font-display text-xl font-medium text-ink">
            <a href="{{ route('team.show', $member) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $member->full_name }}</a>
        </h3>
        @if ($member->professional_title)
            <p class="mt-1 text-sm font-medium text-brand">{{ $member->professional_title }}</p>
        @endif
        @if ($member->short_bio)
            <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-muted">{{ $member->short_bio }}</p>
        @endif
        <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand">Lihat profil <x-ui-icon name="arrow-right" class="h-4 w-4" /></span>
    </div>
</article>
