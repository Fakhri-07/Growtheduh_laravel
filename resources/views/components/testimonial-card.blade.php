@props(['testimonial'])
<figure class="card flex h-full flex-col p-6 transition duration-300 hover:-translate-y-1 hover:shadow-lift">
    <div class="flex items-center justify-between gap-3">
        <x-star-rating :value="$testimonial->rating" />
        <x-ui-icon name="quote" class="h-[22px] w-[22px] text-sand" />
    </div>
    @if ($testimonial->doctor)
        <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-brand-dark"><x-ui-icon name="stethoscope" class="h-3.5 w-3.5" /> Ulasan untuk {{ $testimonial->doctor->name }}</p>
    @endif
    <blockquote class="mt-4 flex-1 text-[15px] leading-relaxed whitespace-pre-line text-ink/85">“{{ $testimonial->content }}”</blockquote>
    <figcaption class="mt-5 border-t border-line pt-4">
        <p class="flex items-center gap-1.5 text-sm font-semibold text-ink">
            {{ $testimonial->display_name }}
            @if ($testimonial->is_verified)
                <span class="inline-flex items-center gap-1 rounded-full bg-brand-soft px-2 py-0.5 text-[11px] font-semibold text-brand-dark"><x-ui-icon name="badge-check" class="h-3 w-3" /> Klien terverifikasi</span>
            @endif
        </p>
        <p class="mt-0.5 text-xs text-muted">{{ collect([$testimonial->service_category, $testimonial->created_at?->translatedFormat('j F Y')])->filter()->implode(' · ') }}</p>
    </figcaption>
</figure>
