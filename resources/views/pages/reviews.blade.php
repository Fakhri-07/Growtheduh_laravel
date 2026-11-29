<x-layouts.site title="Ulasan" description="Ulasan dari klien GROWTHEDUH. Setiap ulasan ditinjau sebelum dipublikasikan.">
    <x-page-header eyebrow="Ulasan" title="Cerita dan pengalaman klien" description="Ulasan ditampilkan setelah ditinjau oleh tim GROWTHEDUH. Kami tidak menampilkan informasi pribadi klien." />

    <section class="py-12 sm:py-16">
        <div class="container-page grid gap-10 lg:grid-cols-12">
            <aside class="lg:col-span-4">
                <div class="card p-7 lg:sticky lg:top-24">
                    <h2 class="text-sm font-semibold tracking-wide text-muted uppercase">Rating keseluruhan</h2>
                    @if ($stats['count'] > 0)
                        <div class="mt-3 flex items-end gap-3"><span class="font-display text-5xl text-ink">{{ number_format($stats['average'], 1) }}</span><span class="mb-1.5 text-sm text-muted">/ 5</span></div>
                        <x-star-rating :value="$stats['average']" :size="20" class="mt-2" />
                        <p class="mt-1 text-sm text-muted">Berdasarkan {{ $stats['count'] }} ulasan</p>
                        <ul class="mt-6 space-y-2">
                            @foreach ($stats['distribution'] as $n => $c)
                                @php $pct = $stats['count'] ? round($c / $stats['count'] * 100) : 0; @endphp
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="w-3 text-ink/70">{{ $n }}</span>
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas" role="img" aria-label="{{ $n }} bintang: {{ $c }} ulasan"><div class="h-full rounded-full bg-bud" style="width: {{ $pct }}%"></div></div>
                                    <span class="w-8 text-right text-muted">{{ $c }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm text-muted">Belum ada ulasan yang dipublikasikan.</p>
                    @endif
                    <a href="#tulis-ulasan" class="btn-primary mt-7 w-full">Tulis Ulasan</a>
                </div>
            </aside>

            <div class="lg:col-span-8">
                @if ($testimonials->isNotEmpty())
                    <div data-stagger class="grid gap-5 sm:grid-cols-2">
                        @foreach ($testimonials as $t)<x-testimonial-card :testimonial="$t" />@endforeach
                    </div>
                    @include('partials.pagination', ['paginator' => $testimonials])
                @else
                    <x-empty-state icon="message-square-quote" title="Belum ada ulasan" description="Jadilah yang pertama membagikan pengalaman Anda bersama GROWTHEDUH." />
                @endif
            </div>
        </div>
    </section>

    <section id="tulis-ulasan" class="border-t border-line bg-white py-16 sm:py-20" aria-labelledby="judul-form-ulasan">
        <div data-reveal class="container-page max-w-2xl">
            <p class="eyebrow">Bagikan pengalaman</p>
            <h2 id="judul-form-ulasan" class="heading-display mt-3 text-3xl">Tulis ulasan</h2>
            <p class="mt-3 text-muted">Ulasan Anda membantu orang lain mengenal GROWTHEDUH. Semua ulasan akan ditinjau terlebih dahulu sebelum ditampilkan.</p>

            <div class="mt-8">
                @if (session('review_sent'))
                    <div role="status" class="flex flex-col items-center rounded-2xl border border-brand/20 bg-brand-soft px-6 py-12 text-center">
                        <x-ui-icon name="circle-check" class="h-10 w-10 text-brand" />
                        <p class="mt-4 font-display text-xl text-ink">Ulasan terkirim</p>
                        <p class="mt-2 max-w-md text-sm text-ink/75">Terima kasih! Ulasan Anda akan ditinjau oleh tim GROWTHEDUH sebelum ditampilkan.</p>
                    </div>
                @else
                    @include('partials.review-form')
                @endif
            </div>
        </div>
    </section>
</x-layouts.site>
