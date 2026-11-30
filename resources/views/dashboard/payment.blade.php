@php
    use App\Enums\Payments\TransactionType;
    $isMembership = $transaction->type === TransactionType::Membership;
@endphp
<x-layouts.site :title="$transaction->isPaid() ? 'Pembayaran berhasil' : 'Pembayaran'" :noindex="true">
    <section class="py-10 sm:py-14">
        <div class="container-page max-w-3xl space-y-6">
            <a href="{{ $isMembership ? route('patient.membership.index') : route('patient.counseling.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> {{ $isMembership ? 'Kembali ke membership' : 'Kembali ke konseling' }}
            </a>

            <x-flash />
            @if ($errors->any())
                <p role="alert" class="flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-danger"><x-ui-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" /> {{ $errors->first() }}</p>
            @endif

            @if ($transaction->isPaid())
                {{-- Success --}}
                <section class="card overflow-hidden text-center">
                    <div class="bg-gradient-to-br from-brand to-brand-dark px-6 py-10 text-white">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/15"><x-ui-icon name="circle-check" class="h-9 w-9" /></span>
                        <h1 class="heading-display mt-4 text-3xl text-white">Simulasi pembayaran berhasil</h1>
                        <p class="mt-2 text-white/80">{{ $transaction->reference }} · {{ $transaction->paid_at->translatedFormat('j F Y, H:i') }}</p>
                    </div>
                    <div class="space-y-4 p-6 sm:p-8">
                        @if ($isMembership && $transaction->subscription)
                            <x-membership-badge :level="\App\Enums\Membership\MembershipLevel::Premium" />
                            <p class="text-ink"><strong>{{ $transaction->subscription->planName() }}</strong> aktif
                                {{ $transaction->subscription->starts_at->translatedFormat('j F Y') }} – {{ $transaction->subscription->ends_at->translatedFormat('j F Y') }}.</p>
                            <a href="{{ route('patient.membership.index') }}" class="btn-primary"><x-ui-icon name="crown" class="h-4 w-4" /> Lihat membership saya</a>
                        @elseif ($booking)
                            <p class="text-ink">Booking <strong>{{ $booking->reference }}</strong> terkonfirmasi.</p>
                            <p class="text-sm text-muted">{{ $booking->serviceName() }} · {{ $booking->doctorName() }} · {{ $booking->scheduleLabel() }}</p>
                            <div class="flex flex-wrap justify-center gap-3">
                                @if ($whatsappUrl)
                                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn bg-[#1f8f4e] text-white hover:bg-[#187a42]"><x-brand-icon name="whatsapp" :size="18" /> Hubungi GROWTHEDUH via WhatsApp</a>
                                @endif
                                <a href="{{ route('patient.counseling.show', $booking) }}" class="btn-outline">Detail booking</a>
                            </div>
                            <p class="text-xs text-muted">WhatsApp digunakan untuk mengoordinasikan sesi konsultasi Anda dengan tim GROWTHEDUH.</p>
                        @endif
                        <x-simulation-banner class="text-left">Status "lunas" pada transaksi ini adalah hasil simulasi.</x-simulation-banner>
                    </div>
                </section>
            @endif

            {{-- Summary --}}
            <section class="card p-6 sm:p-8" aria-labelledby="judul-ringkasan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="eyebrow">{{ $transaction->type->label() }}</p>
                        <h2 id="judul-ringkasan" class="heading-display mt-2 text-2xl">{{ $transaction->isPaid() ? 'Rincian transaksi' : 'Ringkasan pembayaran' }}</h2>
                    </div>
                    <x-status-pill :color="$transaction->status->color()" :label="$transaction->status->label()" />
                </div>

                <dl class="mt-6 divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Nomor transaksi</dt><dd class="font-medium text-ink">{{ $transaction->reference }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Item</dt><dd class="text-right font-medium text-ink">{{ $transaction->description }}</dd></div>
                    @if ($booking)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Jadwal</dt><dd class="text-right text-ink">{{ $booking->scheduleLabel() }}</dd></div>
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Harga per sesi</dt><dd class="text-ink">{{ $booking->money('unit_price') }} × {{ $booking->sessions }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Subtotal</dt><dd class="text-ink">{{ $transaction->money('subtotal') }}</dd></div>
                    @if ((float) $transaction->discount_amount > 0)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Diskon Premium @if ($booking?->pricing_snapshot['discount']['name'] ?? null)<span class="block text-xs">{{ $booking->pricing_snapshot['discount']['name'] }}</span>@endif</dt><dd class="text-brand-dark">− {{ $transaction->money('discount_amount') }}</dd></div>
                    @endif
                    @if ((float) $transaction->tax_rate > 0)
                        @php $rate = rtrim(rtrim(number_format($transaction->tax_rate, 2, ',', '.'), '0'), ','); @endphp
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-muted">PPN {{ $rate }}% {{ $transaction->tax_included ? '(sudah termasuk)' : '' }}</dt>
                            <dd class="text-ink">{{ $transaction->money('tax_amount') }}</dd>
                        </div>
                        @if ($transaction->tax_included)
                            <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Dasar pengenaan pajak</dt><dd class="text-ink">{{ \App\Support\Money::format((float) $transaction->total - (float) $transaction->tax_amount) }}</dd></div>
                        @endif
                    @endif
                    <div class="flex justify-between gap-4 py-4 text-base"><dt class="font-semibold text-ink">Total</dt><dd class="font-display text-2xl text-ink">{{ $transaction->money('total') }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Metode</dt><dd class="text-ink">{{ $transaction->paymentMethodLabel() }}</dd></div>
                </dl>

                @if ($transaction->isPending())
                    <x-simulation-banner class="mt-6">Menekan "Bayar Sekarang" langsung menandai transaksi ini lunas (simulasi).</x-simulation-banner>
                    @if ($booking?->payment_due_at)
                        <p class="mt-4 flex items-center gap-2 text-sm text-muted"><x-ui-icon name="hourglass" class="h-4 w-4 text-bud" /> Selesaikan sebelum {{ $booking->payment_due_at->translatedFormat('j F Y, H:i') }} — jadwal ditahan sampai saat itu.</p>
                    @endif
                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <form method="post" action="{{ route('patient.payments.cancel', $transaction) }}">
                            @csrf
                            <button type="submit" class="btn-outline w-full">Batalkan</button>
                        </form>
                        <form method="post" action="{{ route('patient.payments.pay', $transaction) }}" data-loading-form>
                            @csrf
                            <x-submit-button class="w-full px-8 py-3" loading="Memproses simulasi…">
                                <x-ui-icon name="wallet" class="h-4 w-4" /> Bayar Sekarang
                            </x-submit-button>
                        </form>
                    </div>
                @endif
            </section>
        </div>
    </section>
</x-layouts.site>
