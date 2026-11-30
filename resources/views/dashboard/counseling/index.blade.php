<x-layouts.site title="Konseling" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Pasien" title="Konseling"
        description="Pesan sesi konseling dengan psikolog GROWTHEDUH dan lihat booking Anda." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-8">
            <a href="{{ route('patient.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke dashboard
            </a>
            <x-flash />

            <section aria-labelledby="judul-layanan" class="space-y-4">
                <h2 id="judul-layanan" class="text-lg font-semibold text-ink">Pilih layanan konseling</h2>
                @if ($services->isEmpty())
                    <x-empty-state icon="hand-heart" title="Belum ada layanan yang dapat dipesan" description="Layanan konseling akan tampil di sini setelah diaktifkan admin GROWTHEDUH." />
                @else
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($services as $service)
                            <article class="card flex flex-col p-6">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon :name="$service->icon ?: 'message-circle-heart'" class="h-5 w-5" /></span>
                                <h3 class="mt-4 text-lg font-semibold text-ink">{{ $service->title }}</h3>
                                <p class="mt-1 flex-1 text-sm text-muted">{{ $service->summary }}</p>
                                <p class="mt-4 font-display text-2xl text-ink">{{ $service->sessionPriceLabel() }}</p>
                                <p class="text-xs text-muted">{{ $service->session_duration_minutes }} menit per sesi</p>
                                <a href="{{ route('patient.counseling.create', ['layanan' => $service->slug]) }}" class="btn-primary mt-5"><x-ui-icon name="calendar-clock" class="h-4 w-4" /> Pesan sesi</a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section id="booking-saya" aria-labelledby="judul-booking" class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 id="judul-booking" class="text-lg font-semibold text-ink">Booking saya</h2>
                    <form method="get" class="flex items-center gap-2">
                        <label for="status" class="text-sm text-muted">Status</label>
                        <select id="status" name="status" class="input w-auto py-1.5" onchange="this.form.submit()">
                            <option value="">Semua</option>
                            @foreach (\App\Enums\Counseling\BookingStatus::cases() as $s)
                                <option value="{{ $s->value }}" @selected($statusFilter === $s->value)>{{ $s->label() }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn-outline py-1.5">Terapkan</button></noscript>
                    </form>
                </div>

                @forelse ($bookings as $booking)
                    <a href="{{ route('patient.counseling.show', $booking) }}" class="card flex flex-col gap-3 p-5 transition hover:shadow-lift sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-xs font-medium tracking-wide text-muted uppercase">{{ $booking->reference }}</p>
                            <p class="mt-0.5 font-semibold text-ink">{{ $booking->serviceName() }} · {{ $booking->doctorName() }}</p>
                            <p class="text-sm text-muted">{{ $booking->scheduleLabel() }} · {{ $booking->sessions }} sesi</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3 sm:flex-col sm:items-end">
                            <span class="font-semibold text-ink">{{ $booking->money('total') }}</span>
                            <div class="flex gap-1.5">
                                <x-status-pill :color="$booking->status->color()" :label="$booking->status->label()" />
                                @if ($booking->transaction)
                                    <x-status-pill :color="$booking->transaction->status->color()" :label="$booking->transaction->status->label()" />
                                @endif
                            </div>
                        </div>
                    </a>
                @empty
                    <x-empty-state icon="calendar-clock" title="Belum ada booking" description="Booking konseling yang Anda buat akan muncul di sini." />
                @endforelse
                @include('partials.pagination', ['paginator' => $bookings])
            </section>
        </div>
    </section>
</x-layouts.site>
