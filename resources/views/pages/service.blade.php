@php
    $waUrl = $service->whatsappUrl($settings);
    $jsonLd = ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $service->title, 'description' => $service->summary,
        'url' => route('services.show', $service), 'provider' => ['@type' => 'Organization', 'name' => $settings->brand_name, 'url' => url('/')], 'areaServed' => 'ID'];
@endphp
<x-layouts.site :title="$service->title" :description="$service->summary">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <section class="border-b border-line bg-white">
        <div class="container-page py-12 sm:py-16">
            <a href="{{ route('services.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Semua layanan</a>
            <div class="mt-8 grid gap-10 lg:grid-cols-12">
                <div class="anim-rise lg:col-span-7">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-soft text-brand"><x-ui-icon :name="$service->icon ?: 'leaf'" class="h-[26px] w-[26px]" /></div>
                    <h1 class="heading-display mt-6 text-4xl leading-tight sm:text-5xl">{{ $service->title }}</h1>
                    <p class="mt-5 text-lg leading-relaxed text-muted">{{ $service->summary }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @if ($service->isBookable())
                            {{-- Guests are sent to /login and come back here after signing in. --}}
                            <a href="{{ route('patient.counseling.create', ['layanan' => $service->slug]) }}" class="btn-primary px-6 py-3.5 text-base">
                                <x-ui-icon name="calendar-clock" class="h-5 w-5" /> Pesan sesi · {{ $service->sessionPriceLabel() }}
                            </a>
                        @endif
                        <x-wa-button :href="$waUrl" label="Tanya layanan ini via WhatsApp" size="lg" :variant="$service->isBookable() ? 'outline' : 'primary'" />
                    </div>
                </div>
                @if ($service->imageUrl())
                    <img src="{{ $service->imageUrl() }}" alt="Ilustrasi {{ $service->title }}" class="aspect-[4/3] w-full rounded-3xl object-cover lg:col-span-5">
                @endif
            </div>
        </div>
    </section>

    <section class="py-14 sm:py-20">
        <div class="container-page grid gap-10 lg:grid-cols-12">
            <div data-reveal class="space-y-8 lg:col-span-8">
                @if ($service->description)<p class="text-lg leading-relaxed whitespace-pre-line text-ink/85">{{ $service->description }}</p>@endif
                @include('partials.service-details', ['service' => $service])
            </div>
            <aside class="lg:col-span-4">
                <div class="card sticky top-24 p-6">
                    <h2 class="font-display text-xl font-medium text-ink">Ingin tahu lebih lanjut?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Admin {{ $settings->brand_name }} siap membantu menjelaskan layanan, jadwal, dan informasi biaya.</p>
                    <x-wa-button :href="$waUrl" label="Chat admin" :full="true" class="mt-5" />
                </div>
            </aside>
        </div>
    </section>

    <section class="pb-16"><div class="container-page"><x-emergency-notice /></div></section>

    @if ($others->isNotEmpty())
        <section class="border-t border-line bg-white py-16 sm:py-20" aria-labelledby="layanan-lain">
            <div class="container-page">
                <h2 id="layanan-lain" class="heading-display text-2xl sm:text-3xl">Layanan lainnya</h2>
                <div data-stagger class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $s)<x-service-card :service="$s" />@endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
