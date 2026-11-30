{{--
    Booking in steps. Steps 1–3 are simple GET links/forms (work without JS);
    the final POST sends only ids, date, time, sessions and a note — the price
    shown here is a preview; the server recalculates it.
--}}
@php
    $step = fn (array $extra = []) => route('patient.counseling.create', array_filter(array_merge([
        'layanan' => $service?->slug, 'psikolog' => $doctor?->id, 'tanggal' => $date, 'sesi' => $sessions,
    ], $extra), fn ($v) => $v !== null));
@endphp
<x-layouts.site title="Pesan konseling" :noindex="true">
    <x-dashboard-header eyebrow="Konseling" title="Pesan sesi konseling" description="Pilih layanan, psikolog, dan jadwal. Pembayaran menggunakan simulasi (mode development)." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-6">
            <a href="{{ route('patient.counseling.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke konseling
            </a>
            @if ($errors->any())
                <p role="alert" class="flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-danger"><x-ui-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" /> {{ $errors->first() }}</p>
            @endif

            <div class="grid items-start gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    {{-- 1. Service --}}
                    <section class="card p-6" aria-labelledby="langkah-1">
                        <h2 id="langkah-1" class="flex items-center gap-2 font-semibold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand text-xs text-white">1</span> Layanan</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($services as $s)
                                <a href="{{ route('patient.counseling.create', ['layanan' => $s->slug]) }}" @if ($service?->is($s)) aria-current="true" @endif
                                    class="rounded-xl border p-4 transition {{ $service?->is($s) ? 'border-brand bg-brand-soft ring-1 ring-brand/30' : 'border-line hover:border-brand/40' }}">
                                    <p class="font-semibold text-ink">{{ $s->title }}</p>
                                    <p class="text-sm text-muted">{{ $s->sessionPriceLabel() }} · {{ $s->session_duration_minutes }} menit</p>
                                </a>
                            @endforeach
                        </div>
                    </section>

                    {{-- 2. Psychologist --}}
                    @if ($service)
                        <section class="card p-6" aria-labelledby="langkah-2">
                            <h2 id="langkah-2" class="flex items-center gap-2 font-semibold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand text-xs text-white">2</span> Psikolog</h2>
                            @if ($doctors->isEmpty())
                                <p class="mt-3 text-sm text-muted">Belum ada psikolog yang tersedia untuk layanan ini.</p>
                            @else
                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    @foreach ($doctors as $d)
                                        @php $photo = $d->doctorProfile?->photoUrl(); $bio = $d->doctorProfile?->teamMember?->short_bio; @endphp
                                        <a href="{{ $step(['psikolog' => $d->id, 'tanggal' => null]) }}" @if ($doctor?->is($d)) aria-current="true" @endif
                                            class="flex gap-3 rounded-xl border p-4 transition {{ $doctor?->is($d) ? 'border-brand bg-brand-soft ring-1 ring-brand/30' : 'border-line hover:border-brand/40' }}">
                                            @if ($photo)
                                                <img src="{{ $photo }}" alt="" class="h-14 w-14 shrink-0 rounded-full object-cover">
                                            @else
                                                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-white font-display text-xl text-brand-dark ring-1 ring-line">{{ mb_strtoupper(mb_substr($d->name, 0, 1)) }}</span>
                                            @endif
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-ink">{{ $d->name }}</span>
                                                <span class="block text-sm text-brand-dark">{{ $d->doctorProfile?->specialization ?: 'Psikolog' }}</span>
                                                @if ($bio)<span class="mt-1 line-clamp-2 block text-xs text-muted">{{ $bio }}</span>@endif
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    {{-- 3. Date & time --}}
                    @if ($doctor)
                        <section class="card p-6" aria-labelledby="langkah-3">
                            <h2 id="langkah-3" class="flex items-center gap-2 font-semibold text-ink"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand text-xs text-white">3</span> Jadwal</h2>
                            <form method="get" action="{{ route('patient.counseling.create') }}" class="mt-4 flex flex-wrap items-end gap-3">
                                <input type="hidden" name="layanan" value="{{ $service->slug }}">
                                <input type="hidden" name="psikolog" value="{{ $doctor->id }}">
                                <input type="hidden" name="sesi" value="{{ $sessions }}">
                                <div class="min-w-[14rem] flex-1">
                                    <label for="tanggal" class="label">Tanggal</label>
                                    <select id="tanggal" name="tanggal" class="input" onchange="this.form.submit()">
                                        <option value="">— Pilih tanggal —</option>
                                        @foreach ($dates as $value => $label)
                                            <option value="{{ $value }}" @selected($date === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <noscript><button class="btn-outline">Lihat jam</button></noscript>
                            </form>

                            @if ($date)
                                <form method="post" action="{{ route('patient.counseling.store') }}" class="mt-6 space-y-5" data-loading-form>
                                    @csrf
                                    <input type="hidden" name="service_id" value="{{ $service->id }}">
                                    <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
                                    <input type="hidden" name="date" value="{{ $date }}">
                                    <fieldset>
                                        <legend class="label">Jam (WIB)</legend>
                                        @if ($slots === [])
                                            <p class="text-sm text-muted">Tidak ada jam tersedia pada tanggal ini. Silakan pilih tanggal lain.</p>
                                        @else
                                            <div class="flex flex-wrap gap-2">
                                                @foreach ($slots as $slot)
                                                    <label class="cursor-pointer">
                                                        <input type="radio" name="time" value="{{ $slot }}" class="peer sr-only" required @checked(old('time') === $slot)>
                                                        <span class="inline-flex rounded-full border border-line px-4 py-2 text-sm font-medium text-ink transition peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40 hover:border-brand/50">{{ $slot }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                    </fieldset>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label for="sessions" class="label">Jumlah sesi</label>
                                            <select id="sessions" name="sessions" class="input">
                                                @foreach (range(1, max(1, $service->max_sessions)) as $n)
                                                    <option value="{{ $n }}" @selected($sessions === $n)>{{ $n }} sesi</option>
                                                @endforeach
                                            </select>
                                            <p class="hint">Sesi berikutnya dijadwalkan bersama tim GROWTHEDUH.</p>
                                        </div>
                                        <div>
                                            <label for="notes" class="label">Catatan untuk admin <span class="font-normal text-muted">(opsional)</span></label>
                                            <input id="notes" name="notes" maxlength="500" value="{{ old('notes') }}" class="input" placeholder="mis. preferensi online/offline">
                                            <p class="hint">Jangan menuliskan diagnosis atau detail kondisi pribadi.</p>
                                        </div>
                                    </div>
                                    @if ($slots !== [])
                                        <x-submit-button class="w-full py-3 sm:w-auto" loading="Menyiapkan pembayaran…">
                                            <x-ui-icon name="receipt" class="h-4 w-4" /> Lanjut ke pembayaran
                                        </x-submit-button>
                                    @endif
                                </form>
                            @endif
                        </section>
                    @endif
                </div>

                {{-- Summary --}}
                <aside class="card p-6 lg:sticky lg:top-24 lg:col-span-4" aria-labelledby="judul-ringkas">
                    <h2 id="judul-ringkas" class="font-semibold text-ink">Ringkasan</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div><dt class="text-muted">Layanan</dt><dd class="font-medium text-ink">{{ $service?->title ?? '—' }}</dd></div>
                        <div><dt class="text-muted">Psikolog</dt><dd class="font-medium text-ink">{{ $doctor?->name ?? '—' }}</dd></div>
                        <div><dt class="text-muted">Tanggal</dt><dd class="font-medium text-ink">{{ $date ? $dates[$date] : '—' }}</dd></div>
                        @if ($preview)
                            <div class="border-t border-line pt-3"><dt class="text-muted">Harga</dt><dd class="text-ink">{{ \App\Support\Money::format($service->price_per_session) }} × {{ $sessions }} sesi = {{ \App\Support\Money::format($preview['subtotal']) }}</dd></div>
                            @if ($preview['discount'] > 0)
                                <div><dt class="text-muted">Diskon Premium</dt><dd class="text-brand-dark">− {{ \App\Support\Money::format($preview['discount']) }}</dd></div>
                            @elseif (! $isPremium)
                                <p class="rounded-lg bg-canvas px-3 py-2 text-xs text-muted">Member Premium dapat memperoleh diskon untuk layanan tertentu. <a href="{{ route('patient.membership.index') }}" class="font-medium text-brand underline">Lihat membership</a></p>
                            @endif
                            <div class="border-t border-line pt-3"><dt class="text-muted">Perkiraan total</dt><dd class="font-display text-2xl text-ink">{{ \App\Support\Money::format($preview['final']) }}</dd></div>
                        @endif
                    </dl>
                    <x-simulation-banner class="mt-5 text-xs">Total akhir dihitung ulang di server saat booking dibuat.</x-simulation-banner>
                </aside>
            </div>
        </div>
    </section>
</x-layouts.site>
