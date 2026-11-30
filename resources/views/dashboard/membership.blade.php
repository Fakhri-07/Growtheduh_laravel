@php
    use App\Enums\Membership\MembershipLevel;
    use App\Enums\Membership\SubscriptionStatus;
    $isPremium = $level === MembershipLevel::Premium;
    $expired = ! $isPremium && $hasHistory;
@endphp
<x-layouts.site title="Membership" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Pasien" title="Membership"
        description="Status membership Anda, manfaat Free dan Premium, serta pembelian Premium." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-8">
            <a href="{{ route('patient.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke dashboard
            </a>

            <x-flash />
            @if ($errors->any())
                <p role="alert" class="flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-danger"><x-ui-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" /> {{ $errors->first() }}</p>
            @endif

            {{-- Current status --}}
            <section class="card overflow-hidden" aria-labelledby="judul-status">
                <div class="flex flex-col gap-6 p-6 sm:p-8 md:flex-row md:items-center md:justify-between {{ $isPremium ? 'bg-gradient-to-r from-[#fff8ec] to-white' : '' }}">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-membership-badge :level="$level" />
                            @if ($expired)
                                <x-status-pill color="danger" label="Membership berakhir" />
                            @endif
                        </div>
                        <h2 id="judul-status" class="heading-display mt-4 text-2xl sm:text-3xl">
                            @if ($isPremium) {{ $current->planName() }}
                            @elseif ($expired) Membership Premium Anda telah berakhir
                            @else Anda adalah Free Member
                            @endif
                        </h2>
                        @if ($isPremium)
                            <p class="mt-2 text-muted">
                                Aktif sejak {{ $current->starts_at->translatedFormat('j F Y') }} hingga
                                <strong class="text-ink">{{ $current->ends_at->translatedFormat('j F Y, H:i') }}</strong>
                                · sisa {{ (int) ceil(now()->diffInSeconds($current->ends_at) / 86400) }} hari
                            </p>
                            @if ($validUntil && $validUntil->gt($current->ends_at))
                                <p class="mt-1 text-sm text-brand-dark">Sudah diperpanjang hingga {{ $validUntil->translatedFormat('j F Y') }}.</p>
                            @endif
                        @elseif ($expired)
                            <p class="mt-2 max-w-xl text-muted">Akun Anda kembali menjadi Free Member. Riwayat membership tetap tersimpan. Perpanjang untuk mendapatkan manfaat Premium lagi.</p>
                        @else
                            <p class="mt-2 max-w-xl text-muted">Semua fitur dasar akun pasien sudah dapat Anda gunakan. Berlangganan Premium untuk manfaat tambahan.</p>
                        @endif
                    </div>
                    @if ($plans->contains(fn ($p) => $p->isPurchasable()))
                        <a href="#paket" class="btn-primary shrink-0">
                            <x-ui-icon name="crown" class="h-4 w-4" /> {{ $isPremium || $expired ? 'Perpanjang membership' : 'Upgrade ke Premium' }}
                        </a>
                    @endif
                </div>
                @if ($isPremium && $myBenefits->isNotEmpty())
                    <div class="border-t border-line px-6 py-5 sm:px-8">
                        <p class="text-xs font-semibold tracking-wide text-muted uppercase">Manfaat Premium Anda</p>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($myBenefits as $benefit)
                                <li class="flex items-start gap-2 text-sm text-ink/85"><x-ui-icon name="circle-check" class="mt-0.5 h-4 w-4 shrink-0 text-brand" /> <span><strong>{{ $benefit->name }}</strong>@if ($benefit->detail()) — {{ $benefit->detail() }}@endif</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            {{-- Plans --}}
            <section id="paket" class="space-y-5" aria-labelledby="judul-paket">
                <div>
                    <h2 id="judul-paket" class="text-lg font-semibold text-ink">Paket Premium</h2>
                    <p class="text-sm text-muted">Membership Premium terpisah dari pemesanan sesi konseling dan tidak termasuk sesi konseling.</p>
                </div>
                <x-simulation-banner>Pembelian membership menggunakan simulasi pembayaran.</x-simulation-banner>

                <div class="grid gap-5 lg:grid-cols-3">
                    <div class="card flex flex-col p-6">
                        <x-membership-badge :level="MembershipLevel::Free" class="self-start" />
                        <p class="mt-4 font-display text-2xl text-ink">Gratis</p>
                        <p class="text-sm text-muted">Untuk setiap akun pasien</p>
                        <ul class="mt-5 flex-1 space-y-2.5 text-sm text-ink/85">
                            @foreach ($freeFeatures as $feature)
                                <li class="flex items-start gap-2"><x-ui-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand" /> {{ $feature }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-6 rounded-xl bg-canvas px-4 py-2.5 text-center text-sm font-medium text-muted">{{ $isPremium ? 'Termasuk dalam Premium' : 'Paket Anda saat ini' }}</p>
                    </div>

                    @forelse ($plans as $plan)
                        <div class="card relative flex flex-col p-6 ring-1 ring-bud/30">
                            <x-membership-badge :level="MembershipLevel::Premium" class="self-start" />
                            <p class="mt-4 text-lg font-semibold text-ink">{{ $plan->name }}</p>
                            @if ($plan->price !== null)
                                <p class="font-display text-3xl text-ink">{{ $plan->priceLabel() }}</p>
                                <p class="text-sm text-muted">{{ $plan->priceBreakdown()['included'] ? 'Sudah termasuk PPN '.rtrim(rtrim(number_format($plan->tax_rate, 2, ',', '.'), '0'), ',').'%' : 'Belum termasuk PPN' }} · {{ $plan->durationLabel() }} ({{ $plan->duration_days }} hari)</p>
                            @else
                                <p class="font-display text-2xl text-ink">Harga belum tersedia</p>
                            @endif
                            @if ($plan->promo_text)
                                <p class="mt-2 inline-flex self-start rounded-full bg-sand-soft px-2.5 py-0.5 text-xs font-semibold text-[#8a6d1f]">{{ $plan->promo_text }}</p>
                            @endif
                            @if ($plan->description)
                                <p class="mt-3 text-sm text-muted">{{ $plan->description }}</p>
                            @endif
                            <ul class="mt-5 flex-1 space-y-2.5 text-sm text-ink/85">
                                <li class="flex items-start gap-2"><x-ui-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand" /> Semua fitur Free Member</li>
                                <li class="flex items-start gap-2"><x-ui-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand" /> Lencana Premium di profil</li>
                                @foreach ($planBenefits[$plan->id] as $benefit)
                                    <li class="flex items-start gap-2"><x-ui-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-bud" /> <span>{{ $benefit->name }}@if ($benefit->detail())<span class="block text-xs text-muted">{{ $benefit->detail() }}</span>@endif</span></li>
                                @endforeach
                            </ul>
                            @if ($plan->isPurchasable())
                                <form method="post" action="{{ route('patient.membership.checkout') }}" class="mt-6" data-loading-form>
                                    @csrf
                                    <input type="hidden" name="membership_plan_id" value="{{ $plan->id }}">
                                    <x-submit-button class="w-full" loading="Menyiapkan…">
                                        <x-ui-icon name="crown" class="h-4 w-4" /> {{ $isPremium || $expired ? 'Perpanjang' : 'Langganan' }} {{ $plan->name }}
                                    </x-submit-button>
                                </form>
                                @if ($isPremium)
                                    <p class="mt-2 text-center text-xs text-muted">Masa aktif baru dimulai setelah periode saat ini berakhir.</p>
                                @endif
                            @else
                                <p class="mt-6 rounded-xl bg-canvas px-4 py-2.5 text-center text-sm text-muted">Belum dapat dibeli — hubungi admin.</p>
                            @endif
                        </div>
                    @empty
                        <x-empty-state class="lg:col-span-2" icon="crown" title="Paket Premium belum tersedia" description="Paket Premium akan tampil di sini setelah diaktifkan oleh admin GROWTHEDUH." />
                    @endforelse
                </div>
            </section>

            <div class="grid items-start gap-6 lg:grid-cols-2">
                <section id="riwayat" class="space-y-4" aria-labelledby="judul-riwayat">
                    <h2 id="judul-riwayat" class="text-lg font-semibold text-ink">Riwayat membership</h2>
                    @forelse ($subscriptions as $sub)
                        @php $st = $sub->effectiveStatus(); @endphp
                        <article class="card p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-ink">{{ $sub->planName() }}</p>
                                    <p class="text-sm text-muted">{{ $sub->starts_at->translatedFormat('j M Y') }} – {{ $sub->ends_at->translatedFormat('j M Y') }}</p>
                                </div>
                                <x-status-pill :color="$st->color()" :label="$st === SubscriptionStatus::Active && $sub->starts_at->isFuture() ? 'Dimulai '.$sub->starts_at->translatedFormat('j M Y') : $st->label()" />
                            </div>
                            <p class="mt-2 text-xs text-muted">{{ $sub->activation_type->label() }}@if ($sub->amount !== null && ! $sub->activation_type->isGrant()) · {{ \App\Support\Money::format($sub->amount) }}@endif</p>
                        </article>
                    @empty
                        <x-empty-state icon="history" title="Belum ada riwayat Premium" description="Setiap periode Premium yang pernah Anda miliki akan tercatat di sini." />
                    @endforelse
                    @include('partials.pagination', ['paginator' => $subscriptions])
                </section>

                <section class="space-y-4" aria-labelledby="judul-pembelian">
                    <div class="flex items-end justify-between gap-3">
                        <h2 id="judul-pembelian" class="text-lg font-semibold text-ink">Pembelian membership</h2>
                        <a href="{{ route('patient.transactions.index', ['jenis' => 'membership']) }}" class="text-sm font-medium text-brand hover:underline">Semua transaksi</a>
                    </div>
                    @forelse ($purchases as $tx)
                        <a href="{{ route('patient.payments.show', $tx) }}" class="card flex items-center justify-between gap-3 p-4 transition hover:shadow-lift">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ $tx->description }}</p>
                                <p class="text-xs text-muted">{{ $tx->reference }} · {{ $tx->created_at->translatedFormat('j M Y H:i') }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-ink">{{ $tx->money('total') }}</p>
                                <x-status-pill :color="$tx->status->color()" :label="$tx->status->label()" />
                            </div>
                        </a>
                    @empty
                        <x-empty-state icon="receipt" title="Belum ada pembelian" description="Pembelian membership Premium Anda akan tercatat di sini." />
                    @endforelse

                    @if ($notifications->isNotEmpty())
                        <div class="card p-5">
                            <h3 class="text-sm font-semibold text-ink">Pemberitahuan terbaru</h3>
                            <ul class="mt-3 divide-y divide-line">
                                @foreach ($notifications as $n)
                                    <li class="py-2.5">
                                        <p class="text-sm font-medium text-ink">{{ $n->data['title'] ?? '' }}</p>
                                        <p class="text-sm text-muted">{{ $n->data['message'] ?? '' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ $n->created_at->diffForHumans() }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </section>
</x-layouts.site>
