<x-layouts.site title="Tim Profesional" description="Kenali tim profesional GROWTHEDUH yang mendampingi Anda untuk bertumbuh dan memahami diri.">
    <x-page-header eyebrow="Tim Profesional" title="Tim di balik GROWTHEDUH" description="Profil tim yang mendampingi Anda dengan pendekatan profesional, hangat, dan empatik." />
    <section class="py-16 sm:py-20">
        <div class="container-page">
            @if ($team->isNotEmpty())
                <div data-stagger class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($team as $member)<x-team-card :member="$member" />@endforeach
                </div>
            @else
                <x-empty-state icon="users" title="Profil tim segera hadir" />
            @endif
        </div>
    </section>
    <section class="pb-20"><div class="container-page"><x-contact-panel /></div></section>
</x-layouts.site>
