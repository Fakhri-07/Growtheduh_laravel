<x-layouts.site :title="'Booking '.$booking->reference" :noindex="true">
    <section class="py-10 sm:py-14">
        <div class="container-page max-w-3xl space-y-6">
            <a href="{{ route('patient.counseling.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Booking saya
            </a>

            <section class="card p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="eyebrow">Booking konseling</p>
                        <h1 class="heading-display mt-2 text-2xl sm:text-3xl">{{ $booking->reference }}</h1>
                    </div>
                    <x-status-pill :color="$booking->status->color()" :label="$booking->status->label()" />
                </div>

                <dl class="mt-6 grid gap-x-6 divide-y divide-line sm:grid-cols-2 sm:divide-y-0">
                    <x-info-row icon="hand-heart" label="Layanan">{{ $booking->serviceName() }} ({{ $booking->sessions }} sesi × {{ $booking->duration_minutes }} menit)</x-info-row>
                    <x-info-row icon="stethoscope" label="Psikolog">{{ $booking->doctorName() }}@if ($booking->pricing_snapshot['doctor']['specialization'] ?? null) — {{ $booking->pricing_snapshot['doctor']['specialization'] }}@endif</x-info-row>
                    <x-info-row icon="calendar-clock" label="Jadwal">{{ $booking->scheduleLabel() }}</x-info-row>
                    <x-info-row icon="receipt" label="Total">{{ $booking->money('total') }}@if ((float) $booking->discount_amount > 0) <span class="text-muted">(diskon {{ $booking->money('discount_amount') }})</span>@endif</x-info-row>
                    @if ($booking->transaction)
                        <x-info-row icon="wallet" label="Pembayaran">
                            <a href="{{ route('patient.payments.show', $booking->transaction) }}" class="text-brand underline">{{ $booking->transaction->reference }}</a> · {{ $booking->transaction->status->label() }}
                        </x-info-row>
                    @endif
                    @if ($booking->cancellation_reason)
                        <x-info-row icon="circle-x" label="Alasan pembatalan">{{ $booking->cancellation_reason }}</x-info-row>
                    @endif
                </dl>
            </section>

            @if ($booking->canAccessConsultation())
                <section class="card p-6 sm:p-8" aria-labelledby="judul-kontak">
                    <h2 id="judul-kontak" class="text-lg font-semibold text-ink">Koordinasi konsultasi</h2>
                    <p class="mt-1 text-sm text-muted">Booking Anda sudah dibayar (simulasi). Hubungi tim GROWTHEDUH untuk mengoordinasikan sesi — ini bukan tanda bahwa sesi sudah dimulai.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn bg-[#1f8f4e] text-white hover:bg-[#187a42]"><x-brand-icon name="whatsapp" :size="18" /> Hubungi GROWTHEDUH via WhatsApp</a>
                        @else
                            <p class="text-sm text-muted">Nomor WhatsApp GROWTHEDUH belum dikonfigurasi admin.</p>
                        @endif
                        @if ($booking->meeting_url)
                            <a href="{{ $booking->meeting_url }}" target="_blank" rel="noopener noreferrer" class="btn-outline"><x-ui-icon name="video" class="h-4 w-4" /> Gabung konsultasi ({{ $booking->meetingLabel() }})</a>
                        @endif
                    </div>
                    @if ($booking->meeting_instructions)
                        <p class="mt-4 rounded-xl bg-canvas px-4 py-3 text-sm whitespace-pre-line text-ink/80">{{ $booking->meeting_instructions }}</p>
                    @endif
                </section>
            @elseif ($booking->status === \App\Enums\Counseling\BookingStatus::PendingPayment && $booking->transaction?->isPending())
                <a href="{{ route('patient.payments.show', $booking->transaction) }}" class="btn-primary"><x-ui-icon name="wallet" class="h-4 w-4" /> Lanjutkan pembayaran</a>
            @endif
        </div>
    </section>
</x-layouts.site>
