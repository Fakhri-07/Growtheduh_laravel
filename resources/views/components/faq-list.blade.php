{{-- Accessible accordion using native <details> — works without JavaScript. --}}
@props(['faqs'])
@if ($faqs->isNotEmpty())
    <div data-stagger class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
        @foreach ($faqs as $faq)
            <details class="faq-item group">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 text-left font-medium text-ink transition-colors hover:bg-canvas [&::-webkit-details-marker]:hidden">
                    <span>{{ $faq->question }}</span>
                    <x-ui-icon name="chevron-down" class="h-5 w-5 shrink-0 text-brand transition-transform duration-200 group-open:rotate-180" />
                </summary>
                <div class="px-6 pb-6 text-[15px] leading-relaxed whitespace-pre-line text-muted">{{ $faq->answer }}</div>
            </details>
        @endforeach
    </div>
@endif
