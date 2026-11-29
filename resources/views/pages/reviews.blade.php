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
                @auth
                    @if (auth()->user()->isPatient())
                        <div class="flex flex-col items-center rounded-2xl border border-brand/20 bg-brand-soft px-6 py-10 text-center">
                            <x-ui-icon name="message-square-quote" class="h-10 w-10 text-brand" />
                            <p class="mt-4 font-display text-xl text-ink">Pilih psikolog dan tulis ulasan Anda</p>
                            <p class="mt-2 max-w-md text-sm text-ink/75">Ulasan dan riwayatnya tersimpan di akun pasien Anda.</p>
                            <a href="{{ route('patient.reviews.index') }}" class="btn-primary mt-6"><x-ui-icon name="send" class="h-4 w-4" /> Tulis ulasan</a>
                        </div>
                    @else
                        <x-empty-state icon="info" title="Ulasan ditulis oleh pasien"
                            description="Hanya akun pasien yang dapat menulis ulasan untuk psikolog GROWTHEDUH." />
                    @endif
                @else
                    <div class="flex flex-col items-center rounded-2xl border border-line bg-canvas px-6 py-10 text-center">
                        <x-ui-icon name="lock" class="h-10 w-10 text-brand" />
                        <p class="mt-4 font-display text-xl text-ink">Masuk untuk menulis ulasan</p>
                        <p class="mt-2 max-w-md text-sm text-muted">Ulasan dapat ditulis oleh pasien GROWTHEDUH yang sudah memiliki akun, agar Anda dapat melihat riwayat dan status ulasan Anda.</p>
                        <div class="mt-6 flex flex-wrap justify-center gap-3">
                            <a href="{{ route('login') }}" class="btn-primary"><x-ui-icon name="log-in" class="h-4 w-4" /> Masuk</a>
                            <a href="{{ route('register') }}" class="btn-outline"><x-ui-icon name="user-plus" class="h-4 w-4" /> Daftar sebagai pasien</a>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.site>
