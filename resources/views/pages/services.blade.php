<x-layouts.site title="Layanan" description="Layanan GROWTHEDUH: konseling profesional, konseling pernikahan dan keluarga, pendampingan anak berkebutuhan khusus, asesmen psikologi, konseling online dan offline, serta layanan HRD.">
    <x-page-header eyebrow="Layanan" title="Layanan GROWTHEDUH" description="Pendampingan psikologis untuk anak, remaja, dewasa, pasangan, keluarga, hingga organisasi. Hubungi admin untuk mendapatkan informasi yang sesuai dengan kebutuhan Anda.">
        @if ($services->isNotEmpty())
            <nav aria-label="Daftar layanan">
                <ul class="flex flex-wrap gap-2">
                    @foreach ($services as $s)
                        <li><a href="#{{ $s->slug }}" class="inline-flex rounded-full border border-line bg-white px-4 py-2 text-sm font-medium text-ink/80 transition-colors hover:border-brand hover:text-brand-dark">{{ $s->title }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </x-page-header>

    <section class="py-16 sm:py-20">
        <div class="container-page space-y-6">
            @forelse ($services as $i => $service)
                <article id="{{ $service->slug }}" data-reveal aria-labelledby="judul-{{ $service->slug }}" class="card grid gap-8 p-6 transition duration-300 hover:border-brand/25 hover:shadow-lift sm:p-10 lg:grid-cols-12">
                    <div class="lg:col-span-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-soft text-brand"><x-ui-icon :name="$service->icon ?: 'leaf'" class="h-[22px] w-[22px]" /></div>
                            <span class="font-display text-sm text-muted">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <h2 id="judul-{{ $service->slug }}" class="heading-display mt-5 text-2xl sm:text-3xl">{{ $service->title }}</h2>
                        <p class="mt-3 leading-relaxed text-muted">{{ $service->summary }}</p>
                        @if ($service->imageUrl())
                            <img src="{{ $service->imageUrl() }}" alt="Ilustrasi {{ $service->title }}" loading="lazy" class="mt-6 aspect-[16/10] w-full rounded-2xl object-cover">
                        @endif
                    </div>
                    <div class="flex flex-col lg:col-span-7">
                        @if ($service->description)<p class="leading-relaxed whitespace-pre-line text-ink/85">{{ $service->description }}</p>@endif
                        <div class="mt-6">@include('partials.service-details', ['service' => $service])</div>
                        <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-line pt-6">
                            <x-wa-button :href="$service->whatsappUrl($settings)" label="Tanya layanan ini" />
                            <a href="{{ route('services.show', $service) }}" class="btn-ghost">Halaman detail <x-ui-icon name="arrow-right" class="h-4 w-4" /></a>
                        </div>
                    </div>
                </article>
            @empty
                <x-empty-state title="Informasi layanan segera hadir" />
            @endforelse

            <p class="flex items-start gap-2 rounded-2xl bg-white px-5 py-4 text-sm text-muted">
                <x-ui-icon name="info" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />
                Informasi biaya, durasi, dan jadwal layanan dapat ditanyakan langsung kepada admin melalui WhatsApp.
            </p>
        </div>
    </section>

    <section class="pb-20"><div class="container-page"><x-contact-panel /></div></section>
</x-layouts.site>
