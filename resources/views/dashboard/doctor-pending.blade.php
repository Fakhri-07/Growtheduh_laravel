@php $rejected = $profile->verification_status === \App\Enums\VerificationStatus::Rejected; @endphp
<x-layouts.site title="Status Verifikasi Psikolog" :noindex="true">
    <section class="py-14 sm:py-20">
        <div class="container-page">
            <div class="anim-rise mx-auto max-w-xl card p-8 text-center sm:p-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full {{ $rejected ? 'bg-red-50 text-danger' : 'bg-sand-soft text-bud' }}">
                    <x-ui-icon :name="$rejected ? 'shield-alert' : 'clock'" class="h-8 w-8" />
                </span>
                <p class="eyebrow mt-6 justify-center">Portal Psikolog</p>
                <h1 class="heading-display mt-3 text-2xl sm:text-3xl">
                    {{ $rejected ? 'Akun belum dapat disetujui' : 'Akun Anda sedang diverifikasi' }}
                </h1>
                <p class="mt-3 leading-relaxed text-muted">
                    Halo {{ $user->name }}.
                    @if ($rejected)
                        Admin GROWTHEDUH belum dapat menyetujui akun psikolog Anda. Silakan hubungi admin untuk informasi lebih lanjut.
                    @else
                        Dashboard psikolog akan terbuka setelah admin GROWTHEDUH memverifikasi data profesional Anda.
                    @endif
                </p>

                <dl class="mt-6 rounded-xl bg-canvas px-5 text-left divide-y divide-line">
                    <x-info-row icon="badge-check" label="Status verifikasi">{{ $profile->verification_status->label() }}</x-info-row>
                    <x-info-row icon="mail" label="Email">{{ $user->email }}</x-info-row>
                </dl>

                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    @if ($settings->whatsappUrl())
                        <x-wa-button :href="$settings->whatsappUrl()" label="Hubungi admin" />
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-outline"><x-ui-icon name="log-out" class="h-4 w-4" /> Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
