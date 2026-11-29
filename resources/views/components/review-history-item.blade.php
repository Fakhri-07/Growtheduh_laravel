{{-- One of the signed-in patient's own reviews, with its moderation status. --}}
@props(['review'])
@php
    $badge = [
        'pending' => 'bg-sand-soft text-[#8a6d1f] ring-sand/60',
        'approved' => 'bg-brand-soft text-brand-dark ring-brand/15',
        'rejected' => 'bg-red-50 text-danger ring-danger/15',
    ][$review->status] ?? 'bg-canvas text-muted ring-line';
    $icon = ['pending' => 'clock', 'approved' => 'circle-check', 'rejected' => 'circle-x'][$review->status] ?? 'clock';
@endphp
<article {{ $attributes->merge(['class' => 'card p-5 sm:p-6']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium tracking-wide text-muted uppercase">Psikolog</p>
            <h3 class="mt-0.5 truncate font-semibold text-ink">{{ $review->doctor?->name ?? 'GROWTHEDUH' }}</h3>
            @if ($review->doctor?->doctorProfile?->specialization)
                <p class="text-sm text-muted">{{ $review->doctor->doctorProfile->specialization }}</p>
            @endif
        </div>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $badge }}">
            <x-ui-icon :name="$icon" class="h-3.5 w-3.5" /> {{ $review->statusLabel() }}
        </span>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1">
        <x-star-rating :value="$review->rating" />
        <span class="text-sm text-muted">{{ $review->rating }}/5</span>
    </div>
    <p class="mt-3 text-[15px] leading-relaxed whitespace-pre-line text-ink/85">{{ $review->content }}</p>

    <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 border-t border-line pt-3 text-xs text-muted">
        <span class="inline-flex items-center gap-1.5"><x-ui-icon name="calendar" class="h-3.5 w-3.5" /> {{ $review->created_at?->translatedFormat('j F Y, H:i') }}</span>
        <span class="inline-flex items-center gap-1.5"><x-ui-icon name="user-round" class="h-3.5 w-3.5" /> Tampil sebagai “{{ $review->display_name }}”</span>
        @if ($review->service_category)
            <span>{{ $review->service_category }}</span>
        @endif
    </p>
    @if ($review->status === 'pending')
        <p class="mt-2 text-xs text-muted">Ulasan sedang ditinjau tim GROWTHEDUH dan belum tampil di website.</p>
    @endif
</article>
