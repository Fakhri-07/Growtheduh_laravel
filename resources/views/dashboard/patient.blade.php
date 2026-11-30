<x-layouts.site title="Dashboard Pasien" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Pasien" :title="'Halo, '.$user->name.'!'"
        description="Di sini Anda dapat melihat dan memperbarui data profil serta keamanan akun Anda." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-6">
            <x-flash />

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Summary column --}}
                <div class="space-y-6">
                    <section class="card p-6" aria-labelledby="judul-profil">
                        <div class="flex items-center gap-4">
                            <span aria-hidden="true" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-soft font-display text-2xl text-brand-dark ring-1 ring-brand/15">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <h2 id="judul-profil" class="truncate text-lg font-semibold text-ink">{{ $user->name }}</h2>
                                <x-membership-badge :level="$membershipLevel" class="mt-1" />
                            </div>
                        </div>
                        <dl class="mt-4 divide-y divide-line border-t border-line">
                            <x-info-row icon="mail" label="Email">{{ $user->email }}</x-info-row>
                            <x-info-row icon="phone" label="Nomor HP">{{ $profile->phone ?: '—' }}</x-info-row>
                            <x-info-row icon="calendar" label="Tanggal lahir">{{ $profile->birth_date?->translatedFormat('j F Y') ?? '—' }}</x-info-row>
                            <x-info-row icon="map-pin" label="Kota">{{ $profile->city ?: '—' }}</x-info-row>
                        </dl>
                    </section>

                    <section class="card p-6 {{ $subscription ? 'ring-1 ring-bud/40' : '' }}" aria-labelledby="judul-membership">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="judul-membership" class="text-lg font-semibold text-ink">Membership</h2>
                            <x-membership-badge :level="$membershipLevel" />
                        </div>
                        <dl class="mt-2 divide-y divide-line">
                            <x-info-row icon="crown" label="Level">{{ $membershipLevel->label() }}</x-info-row>
                            @if ($subscription)
                                <x-info-row icon="badge-check" label="Paket">{{ $subscription->planName() }}</x-info-row>
                                <x-info-row icon="calendar" label="Mulai">{{ $subscription->starts_at->translatedFormat('j F Y') }}</x-info-row>
                                <x-info-row icon="clock" label="Berakhir">{{ $subscription->ends_at->translatedFormat('j F Y') }}</x-info-row>
                            @else
                                <x-info-row icon="circle-check" label="Status">Aktif — fitur dasar pasien</x-info-row>
                            @endif
                        </dl>
                        <a href="{{ route('patient.membership.index') }}" class="{{ $subscription ? 'btn-outline' : 'btn-primary' }} mt-4 w-full">
                            <x-ui-icon name="crown" class="h-4 w-4" /> {{ $subscription ? 'Kelola membership' : 'Upgrade ke Premium' }}
                        </a>
                    </section>

                    <section class="card p-6" aria-labelledby="judul-konseling">
                        <h2 id="judul-konseling" class="text-lg font-semibold text-ink">Konseling</h2>
                        @if ($nextBooking)
                            <a href="{{ route('patient.counseling.show', $nextBooking) }}" class="mt-3 block rounded-xl bg-brand-soft p-4 transition hover:bg-brand-soft/70">
                                <p class="text-xs font-semibold tracking-wide text-brand-dark uppercase">Sesi berikutnya</p>
                                <p class="mt-1 text-sm font-medium text-ink">{{ $nextBooking->serviceName() }} · {{ $nextBooking->doctorName() }}</p>
                                <p class="text-xs text-muted">{{ $nextBooking->scheduleLabel() }}</p>
                            </a>
                        @else
                            <p class="mt-2 text-sm text-muted">Belum ada sesi terjadwal.</p>
                        @endif
                        <div class="mt-4 grid gap-2">
                            <a href="{{ route('patient.counseling.create') }}" class="btn-primary w-full"><x-ui-icon name="calendar-clock" class="h-4 w-4" /> Pesan sesi konseling</a>
                            <a href="{{ route('patient.counseling.index') }}" class="btn-outline w-full">Booking saya</a>
                            <a href="{{ route('patient.transactions.index') }}" class="btn-ghost w-full"><x-ui-icon name="receipt" class="h-4 w-4" /> Transaksi ({{ $transactionCount }})</a>
                        </div>
                    </section>

                    <section class="card p-6" aria-labelledby="judul-akun">
                        <h2 id="judul-akun" class="text-lg font-semibold text-ink">Informasi akun</h2>
                        <dl class="mt-2 divide-y divide-line">
                            <x-info-row icon="shield-check" label="Jenis akun">Pasien</x-info-row>
                            <x-info-row icon="circle-check" label="Status">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-dark">Aktif</span>
                            </x-info-row>
                            <x-info-row icon="clock" label="Terdaftar sejak">{{ $user->created_at?->translatedFormat('j F Y') }}</x-info-row>
                        </dl>
                    </section>

                    <section class="card p-6" aria-labelledby="judul-ulasan">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="judul-ulasan" class="text-lg font-semibold text-ink">Ulasan saya</h2>
                            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-dark">{{ $reviewCount }} ulasan</span>
                        </div>
                        @if ($latestReview)
                            <div class="mt-4 rounded-xl bg-canvas p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <x-star-rating :value="$latestReview->rating" :size="14" />
                                    <span class="text-xs text-muted">{{ $latestReview->statusLabel() }}</span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-sm text-ink/80">{{ $latestReview->content }}</p>
                                <p class="mt-2 text-xs text-muted">{{ $latestReview->doctor?->name }} · {{ $latestReview->created_at?->translatedFormat('j M Y') }}</p>
                            </div>
                        @else
                            <p class="mt-2 text-sm text-muted">Anda belum menulis ulasan. Bagikan pengalaman Anda bersama psikolog GROWTHEDUH.</p>
                        @endif
                        <a href="{{ route('patient.reviews.index') }}" class="btn-outline mt-4 w-full">
                            <x-ui-icon name="message-square-quote" class="h-4 w-4" /> Tulis & lihat ulasan
                        </a>
                    </section>

                    @if ($settings->whatsappUrl())
                        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand via-brand to-brand-dark p-6 text-white shadow-lift">
                            <div aria-hidden="true" class="absolute -top-10 -right-10 h-28 w-28 rounded-full bg-leaf/30 blur-2xl"></div>
                            <h2 class="relative font-display text-lg">Butuh bantuan?</h2>
                            <p class="relative mt-1.5 text-sm text-white/75">Untuk informasi layanan dan jadwal, hubungi admin GROWTHEDUH.</p>
                            <x-wa-button :href="$settings->whatsappUrl()" label="Chat Admin" variant="light" size="sm" class="relative mt-4" />
                        </section>
                    @endif
                </div>

                {{-- Forms column --}}
                <div class="space-y-6 lg:col-span-2">
                    <section class="card p-6 sm:p-8" aria-labelledby="judul-edit">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon name="user-round-pen" class="h-5 w-5" /></span>
                            <div>
                                <h2 id="judul-edit" class="text-lg font-semibold text-ink">Edit profil</h2>
                                <p class="text-sm text-muted">Data ini hanya terlihat oleh Anda dan admin GROWTHEDUH.</p>
                            </div>
                        </div>

                        @php $bag = 'updateProfile'; $e = $errors->getBag($bag); @endphp
                        <form method="post" action="{{ route('patient.profile.update') }}" class="mt-6 space-y-5" data-loading-form novalidate>
                            @csrf
                            @method('put')
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="name" class="label">Nama lengkap</label>
                                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="input {{ $e->has('name') ? 'border-danger' : '' }}">
                                    <x-field-error name="name" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="email" class="label">Email</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="input {{ $e->has('email') ? 'border-danger' : '' }}">
                                    <x-field-error name="email" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="phone" class="label">Nomor HP / WhatsApp</label>
                                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $profile->phone) }}" required inputmode="tel" autocomplete="tel" placeholder="081234567890" class="input {{ $e->has('phone') ? 'border-danger' : '' }}">
                                    <x-field-error name="phone" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="birth_date" class="label">Tanggal lahir <span class="font-normal text-muted">(opsional)</span></label>
                                    <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $profile->birth_date?->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="input {{ $e->has('birth_date') ? 'border-danger' : '' }}">
                                    <x-field-error name="birth_date" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="city" class="label">Kota <span class="font-normal text-muted">(opsional)</span></label>
                                    <input id="city" name="city" value="{{ old('city', $profile->city) }}" maxlength="100" autocomplete="address-level2" class="input {{ $e->has('city') ? 'border-danger' : '' }}">
                                    <x-field-error name="city" :bag="$bag" />
                                </div>
                            </div>
                            <x-submit-button loading="Menyimpan…">Simpan profil</x-submit-button>
                        </form>
                    </section>

                    @include('dashboard.partials.password-form')
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
