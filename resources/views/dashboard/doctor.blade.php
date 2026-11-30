<x-layouts.site title="Dashboard Psikolog" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Psikolog" :title="'Selamat datang, '.$user->name"
        description="Kelola profil profesional dan keamanan akun Anda." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-6">
            <x-flash />

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Summary column --}}
                <div class="space-y-6">
                    <section class="card overflow-hidden" aria-labelledby="judul-profil">
                        <div class="h-20 bg-gradient-to-r from-brand to-brand-dark"></div>
                        <div class="-mt-10 px-6 pb-6">
                            @if ($photo = $profile?->photoUrl())
                                <img src="{{ $photo }}" alt="Foto {{ $user->name }}" width="80" height="80" class="h-20 w-20 rounded-full border-4 border-white object-cover shadow-soft">
                            @else
                                <span aria-hidden="true" class="flex h-20 w-20 items-center justify-center rounded-full border-4 border-white bg-brand-soft font-display text-3xl text-brand-dark shadow-soft">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            @endif
                            <h2 id="judul-profil" class="mt-3 text-lg font-semibold text-ink">{{ $user->name }}</h2>
                            <p class="text-sm text-muted">{{ $profile?->specialization ?: 'Psikolog' }}</p>
                            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-1 text-xs font-semibold text-brand-dark">
                                <x-ui-icon name="badge-check" class="h-3.5 w-3.5" /> {{ $profile->verification_status->label() }}
                            </span>

                            <dl class="mt-4 divide-y divide-line border-t border-line">
                                <x-info-row icon="mail" label="Email">{{ $user->email }}</x-info-row>
                                <x-info-row icon="phone" label="Nomor HP">{{ $profile->phone ?: '—' }}</x-info-row>
                                <x-info-row icon="briefcase" label="Spesialisasi">{{ $profile->specialization ?: '—' }}</x-info-row>
                                <x-info-row icon="id-card" label="Nomor STR / SIP">{{ $profile->license_number ?: '—' }}</x-info-row>
                                <x-info-row icon="clock" label="Diverifikasi">{{ $profile->verified_at?->translatedFormat('j F Y') ?? '—' }}</x-info-row>
                            </dl>
                            @if ($profile->teamMember?->is_published)
                                <a href="{{ route('team.show', $profile->teamMember) }}" class="btn-ghost mt-2 -ml-3">
                                    Lihat profil publik <x-ui-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                            @endif
                        </div>
                    </section>

                    <section class="rounded-2xl border border-[#f3d9b1] bg-[#fff8ec] p-5 text-sm leading-relaxed text-ink/80">
                        <p class="flex items-start gap-2.5">
                            <x-ui-icon name="shield-check" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-bud" />
                            <span>Spesialisasi, nomor STR/SIP, dan status verifikasi dikelola oleh admin. Hubungi admin GROWTHEDUH jika data tersebut perlu diperbarui.</span>
                        </p>
                    </section>
                </div>

                {{-- Forms column --}}
                <div class="space-y-6 lg:col-span-2">
                    <section class="card p-6 sm:p-8" aria-labelledby="judul-edit">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon name="user-round-pen" class="h-5 w-5" /></span>
                            <div>
                                <h2 id="judul-edit" class="text-lg font-semibold text-ink">Edit profil</h2>
                                <p class="text-sm text-muted">Perbarui nama, kontak, dan foto profil Anda.</p>
                            </div>
                        </div>

                        @php $bag = 'updateProfile'; $e = $errors->getBag($bag); @endphp
                        <form method="post" action="{{ route('doctor.profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5" data-loading-form novalidate>
                            @csrf
                            @method('put')
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="name" class="label">Nama lengkap & gelar</label>
                                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="input {{ $e->has('name') ? 'border-danger' : '' }}">
                                    <x-field-error name="name" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="email" class="label">Email</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="input {{ $e->has('email') ? 'border-danger' : '' }}">
                                    <x-field-error name="email" :bag="$bag" />
                                </div>
                                <div>
                                    <label for="phone" class="label">Nomor HP <span class="font-normal text-muted">(opsional)</span></label>
                                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $profile->phone) }}" inputmode="tel" autocomplete="tel" placeholder="081234567890" class="input {{ $e->has('phone') ? 'border-danger' : '' }}">
                                    <x-field-error name="phone" :bag="$bag" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="photo" class="label">Foto profil <span class="font-normal text-muted">(JPG, PNG, atau WEBP, maks. 2 MB)</span></label>
                                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                                        class="input cursor-pointer file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-brand-soft file:px-3 file:py-1 file:text-sm file:font-semibold file:text-brand-dark {{ $e->has('photo') ? 'border-danger' : '' }}">
                                    <x-field-error name="photo" :bag="$bag" />
                                    @if ($profile->photo_path)
                                        <label class="mt-2 flex items-center gap-2 text-sm text-ink/80">
                                            <input type="checkbox" name="remove_photo" value="1" class="h-4 w-4 rounded accent-brand"> Hapus foto saat ini
                                        </label>
                                    @endif
                                </div>
                            </div>
                            <x-submit-button loading="Menyimpan…">Simpan profil</x-submit-button>
                        </form>
                    </section>

                    <section class="card p-6 sm:p-8" aria-labelledby="judul-jadwal">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon name="calendar-clock" class="h-5 w-5" /></span>
                            <div>
                                <h2 id="judul-jadwal" class="text-lg font-semibold text-ink">Jadwal konseling</h2>
                                <p class="text-sm text-muted">Booking yang sudah dibayar (simulasi) untuk Anda. Tambahkan tautan Zoom / Google Meet bila diperlukan.</p>
                            </div>
                        </div>
                        @php $mErr = $errors->getBag('meeting'); @endphp
                        @if ($mErr->any())
                            <p role="alert" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-danger">{{ $mErr->first() }}</p>
                        @endif
                        <div class="mt-5 space-y-4">
                            @forelse ($bookings as $b)
                                <details class="rounded-xl border border-line p-4">
                                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                                        <span>
                                            <span class="block text-sm font-semibold text-ink">{{ $b->scheduleLabel() }}</span>
                                            <span class="block text-xs text-muted">{{ $b->reference }} · {{ $b->serviceName() }} · {{ $b->sessions }} sesi</span>
                                        </span>
                                        <span class="flex items-center gap-2">
                                            @if ($b->meeting_url)<x-status-pill color="info" :label="$b->meetingLabel()" />@endif
                                            <x-status-pill :color="$b->status->color()" :label="$b->status->label()" />
                                        </span>
                                    </summary>
                                    <form method="post" action="{{ route('doctor.bookings.meeting', $b) }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                                        @csrf
                                        @method('put')
                                        <select name="meeting_platform" class="input" aria-label="Platform">
                                            <option value="zoom" @selected($b->meeting_platform === 'zoom')>Zoom</option>
                                            <option value="google_meet" @selected($b->meeting_platform === 'google_meet')>Google Meet</option>
                                            <option value="other" @selected($b->meeting_platform === 'other')>Lainnya</option>
                                        </select>
                                        <input name="meeting_url" type="url" value="{{ $b->meeting_url }}" placeholder="https://…" class="input sm:col-span-2" aria-label="Tautan konsultasi">
                                        <textarea name="meeting_instructions" rows="2" maxlength="1000" placeholder="Instruksi (opsional)" class="input sm:col-span-3" aria-label="Instruksi">{{ $b->meeting_instructions }}</textarea>
                                        <button class="btn-outline sm:col-span-3 sm:justify-self-start">Simpan tautan</button>
                                    </form>
                                </details>
                            @empty
                                <x-empty-state icon="calendar-clock" title="Belum ada jadwal" description="Booking yang sudah dibayar untuk Anda akan tampil di sini." />
                            @endforelse
                        </div>
                    </section>

                    @include('dashboard.partials.password-form')
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
