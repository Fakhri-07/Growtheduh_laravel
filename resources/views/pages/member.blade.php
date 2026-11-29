@php
    $sections = $member->profileSections();
    $icons = ['Pendidikan' => 'graduation-cap', 'Bidang Keahlian' => 'sparkles', 'Pengalaman Profesional' => 'briefcase', 'Sertifikasi dan Legalitas' => 'award'];
    $waUrl = $settings->whatsappUrl("Halo {$settings->brand_name}, saya ingin bertanya mengenai layanan bersama {$member->full_name}. Boleh saya mendapatkan informasi lebih lanjut?");
    $description = $member->short_bio ?: "Profil {$member->full_name}".($member->professional_title ? ", {$member->professional_title}" : '')." di {$settings->brand_name}.";
    $jsonLd = array_filter(['@context' => 'https://schema.org', '@type' => 'Person', 'name' => $member->full_name, 'jobTitle' => $member->professional_title,
        'url' => route('team.show', $member), 'worksFor' => ['@type' => 'Organization', 'name' => $settings->brand_name],
        'sameAs' => array_values(array_filter([$member->linkedin_url, $member->profile_url]))]);
@endphp
<x-layouts.site :title="$member->full_name" :description="$description" og-type="profile" :og-image="$member->portraitUrl()">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <section class="border-b border-line bg-white">
        <div class="container-page py-12 sm:py-16">
            <a href="{{ route('team.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Tim profesional</a>
            <div class="mt-8 grid items-center gap-10 md:grid-cols-12">
                <div class="anim-arch relative mx-auto aspect-[4/5] w-full max-w-xs overflow-hidden rounded-t-[999px] rounded-b-[2rem] bg-brand-soft md:col-span-4 md:max-w-none">
                    @if ($member->portraitUrl())
                        <img src="{{ $member->portraitUrl() }}" alt="Foto {{ $member->full_name }}" class="absolute inset-0 h-full w-full object-cover object-top">
                    @else
                        <div class="flex h-full items-center justify-center text-brand/40"><x-ui-icon name="user-round" class="h-20 w-20" /></div>
                    @endif
                </div>
                <div class="anim-rise md:col-span-8" style="--delay: 200ms">
                    <p class="eyebrow">Profil Profesional</p>
                    <h1 class="heading-display mt-3 text-4xl sm:text-5xl">{{ $member->full_name }}</h1>
                    @if ($member->professional_title)<p class="mt-3 text-lg font-medium text-brand">{{ $member->professional_title }}</p>@endif
                    @if ($member->short_bio)<p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">{{ $member->short_bio }}</p>@endif
                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-wa-button :href="$waUrl" label="Hubungi via WhatsApp" />
                        @if ($member->linkedin_url)
                            <a href="{{ $member->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="btn-outline"><x-brand-icon name="linkedin" :size="16" /> LinkedIn</a>
                        @endif
                        @if ($member->profile_url)
                            <a href="{{ $member->profile_url }}" target="_blank" rel="noopener noreferrer" class="btn-outline"><x-ui-icon name="external-link" class="h-4 w-4" /> Profil lainnya</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-14 sm:py-20">
        <div class="container-page max-w-4xl space-y-10">
            @if ($member->biography)
                <div data-reveal>
                    <h2 class="heading-display text-2xl">Tentang Profesional</h2>
                    <p class="mt-4 text-[17px] leading-relaxed whitespace-pre-line text-ink/85">{{ $member->biography }}</p>
                </div>
            @endif
            @if ($sections)
                <div data-stagger class="grid gap-5 sm:grid-cols-2">
                    @foreach ($sections as $heading => $items)
                        <div class="card p-6">
                            <h2 class="flex items-center gap-2 font-semibold text-ink"><x-ui-icon :name="$icons[$heading]" class="h-[18px] w-[18px] text-brand" /> {{ $heading }}</h2>
                            <ul class="mt-4 space-y-2 text-[15px] text-ink/80">
                                @foreach ($items as $item)
                                    <li class="flex gap-2"><span aria-hidden="true" class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-sand"></span>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($reviews->isNotEmpty())
                <div id="ulasan" class="border-t border-line pt-10">
                    <h2 class="heading-display text-2xl">Ulasan klien</h2>
                    <p class="mt-2 text-sm text-muted">Ulasan yang sudah ditinjau tim GROWTHEDUH.</p>
                    <div data-stagger class="mt-6 grid gap-5 sm:grid-cols-2">
                        @foreach ($reviews as $t)<x-testimonial-card :testimonial="$t" />@endforeach
                    </div>
                </div>
            @endif
            @if (! $member->biography && ! $member->short_bio && ! $sections)
                <p class="text-muted">Informasi profil lengkap akan segera diperbarui.</p>
            @endif
        </div>
    </section>
</x-layouts.site>
