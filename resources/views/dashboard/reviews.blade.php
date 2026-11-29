<x-layouts.site title="Ulasan Saya" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Pasien" title="Ulasan saya"
        description="Tulis ulasan untuk psikolog GROWTHEDUH dan lihat riwayat ulasan yang pernah Anda kirim." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-6">
            <a href="{{ route('patient.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke dashboard
            </a>

            <div class="grid items-start gap-6 lg:grid-cols-12">
                {{-- Write a review --}}
                <section class="card p-6 sm:p-8 lg:col-span-7" aria-labelledby="judul-tulis">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon name="message-square-quote" class="h-5 w-5" /></span>
                        <div>
                            <h2 id="judul-tulis" class="text-lg font-semibold text-ink">Tulis ulasan</h2>
                            <p class="text-sm text-muted">Ulasan ditinjau tim GROWTHEDUH sebelum ditampilkan di website.</p>
                        </div>
                    </div>
                    <div class="mt-6">
                        @if ($doctors->isEmpty())
                            <x-empty-state icon="stethoscope" title="Belum ada psikolog yang dapat diulas"
                                description="Daftar psikolog akan muncul di sini setelah akun mereka diverifikasi admin GROWTHEDUH." />
                        @else
                            @include('partials.review-form')
                        @endif
                    </div>
                </section>

                {{-- History --}}
                <section id="riwayat-ulasan" class="space-y-4 lg:col-span-5" aria-labelledby="judul-riwayat">
                    <div class="flex items-end justify-between gap-3">
                        <h2 id="judul-riwayat" class="text-lg font-semibold text-ink">Riwayat ulasan</h2>
                        @if ($reviews->total())
                            <span class="text-sm text-muted">{{ $reviews->total() }} ulasan</span>
                        @endif
                    </div>

                    <x-flash />

                    @forelse ($reviews as $review)
                        <x-review-history-item :review="$review" />
                    @empty
                        <x-empty-state icon="message-square-quote" title="Belum ada ulasan"
                            description="Ulasan yang Anda kirim akan muncul di sini, lengkap dengan status peninjauannya." />
                    @endforelse

                    @include('partials.pagination', ['paginator' => $reviews])
                </section>
            </div>
        </div>
    </section>
</x-layouts.site>
