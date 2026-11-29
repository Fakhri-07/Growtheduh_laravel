@php $mission = $settings->missionItems(); $values = $settings->valueItems(); @endphp
<x-layouts.site title="Tentang Kami" description="Mengenal GROWTHEDUH: platform pengembangan diri dan layanan psikologis yang membantu individu bertumbuh, memahami diri, dan menemukan solusi bersama.">
    <x-page-header eyebrow="Tentang Kami" :title="'Mengenal '.$settings->brand_name" :description="$settings->tagline" />

    <section class="py-16 sm:py-24">
        <div class="container-page grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-7" data-reveal>
                <p class="eyebrow">Siapa kami</p>
                <h2 class="heading-display mt-3 text-3xl leading-tight sm:text-4xl">Platform untuk bertumbuh dan memahami diri</h2>
                @if ($settings->about_intro)<p class="mt-6 text-lg leading-relaxed text-ink/80">{{ $settings->about_intro }}</p>@endif
                @if ($settings->brand_story)
                    <div class="mt-10">
                        <h2 class="font-display text-2xl font-medium text-ink">Cerita Kami</h2>
                        <p class="mt-4 leading-relaxed whitespace-pre-line text-ink/80">{{ $settings->brand_story }}</p>
                    </div>
                @endif
            </div>
            @if ($settings->vision)
                <div class="lg:col-span-5" data-reveal>
                    <div class="rounded-3xl bg-brand-dark p-8 text-white">
                        <p class="text-xs font-semibold tracking-[0.18em] text-sand uppercase">Visi</p>
                        <p class="mt-3 font-display text-2xl leading-snug">{{ $settings->vision }}</p>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if ($mission)
        <section class="pb-16 sm:pb-24" aria-labelledby="misi">
            <div class="container-page">
                <div data-reveal class="max-w-2xl">
                    <p class="eyebrow">Misi</p>
                    <h2 id="misi" class="heading-display mt-3 text-3xl sm:text-4xl">Misi kami</h2>
                </div>
                <ol data-stagger class="mt-10 grid gap-5 md:grid-cols-2">
                    @foreach ($mission as $i => $m)
                        <li class="card group flex gap-5 p-6 transition duration-300 hover:-translate-y-1 hover:shadow-lift sm:p-7">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-leaf to-brand font-display text-lg text-white transition duration-300 group-hover:scale-110">{{ $i + 1 }}</span>
                            <span class="leading-relaxed text-ink/85">{{ $m }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($profile)
        <section class="border-y border-line bg-white py-16 sm:py-24" aria-labelledby="profil">
            <div class="container-page grid items-center gap-12 md:grid-cols-12">
                <div data-reveal class="relative mx-auto aspect-[4/5] w-full max-w-sm overflow-hidden rounded-t-[999px] rounded-b-[2rem] bg-brand-soft md:col-span-5">
                    @if ($profile->portraitUrl())
                        <img src="{{ $profile->portraitUrl() }}" alt="Foto {{ $profile->full_name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover object-top">
                    @endif
                </div>
                <div data-reveal class="md:col-span-7" style="--delay: 150ms">
                    <p class="eyebrow">Profil Profesional</p>
                    <h2 id="profil" class="heading-display mt-3 text-3xl sm:text-4xl">{{ $profile->full_name }}</h2>
                    @if ($profile->professional_title)<p class="mt-2 font-medium text-brand">{{ $profile->professional_title }}</p>@endif
                    @if ($profile->short_bio || $profile->biography)
                        <p class="mt-5 leading-relaxed whitespace-pre-line text-ink/80">{{ $profile->short_bio ?: $profile->biography }}</p>
                    @endif
                    <a href="{{ route('team.show', $profile) }}" class="btn-outline mt-8">Lihat profil lengkap <x-ui-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
            </div>
        </section>
    @endif

    <section class="py-16 sm:py-24" aria-labelledby="nilai">
        <div class="container-page">
            <div data-reveal class="mx-auto max-w-2xl text-center">
                <p class="eyebrow justify-center">Nilai &amp; Pendekatan</p>
                <h2 id="nilai" class="heading-display mt-3 text-3xl sm:text-4xl">Cara kami mendampingi</h2>
            </div>
            @if ($values)
                <ul class="mx-auto mt-8 flex max-w-3xl flex-wrap justify-center gap-2">
                    @foreach ($values as $v)<li class="rounded-full bg-brand-soft px-4 py-2 text-sm font-medium text-brand-dark">{{ $v }}</li>@endforeach
                </ul>
            @endif
            <ul data-stagger class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
                @foreach (\App\Support\Content::approach() as $item)
                    <li class="card p-6 transition duration-300 hover:-translate-y-1.5 hover:shadow-lift">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon :name="$item['icon']" class="h-[22px] w-[22px]" /></div>
                        <h3 class="mt-4 font-semibold text-ink">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @if ($team->count() > 1)
        <section class="border-t border-line bg-white py-16 sm:py-24" aria-labelledby="anggota-tim">
            <div class="container-page">
                <h2 id="anggota-tim" class="heading-display text-3xl" data-reveal>Anggota tim</h2>
                <div data-stagger class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($team as $member)<x-team-card :member="$member" />@endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="pb-16 sm:pb-24"><div class="container-page"><x-contact-panel /></div></section>
</x-layouts.site>
