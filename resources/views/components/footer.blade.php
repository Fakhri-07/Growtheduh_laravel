@props(['waUrl' => null])
@php $footerServices = \App\Models\Service::query()->published()->limit(6)->get(['title', 'slug']); @endphp
<footer class="mt-auto bg-brand-dark text-white/80">
    <div class="container-page grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <a href="{{ route('home') }}" class="inline-flex rounded-2xl bg-white px-4 py-3" aria-label="{{ $settings->brand_name }} — beranda">
                <img src="{{ $settings->logoUrl() }}" alt="Logo {{ $settings->brand_name }}" width="112" height="64" class="h-16 w-auto" loading="lazy">
            </a>
            @if ($settings->footer_description)
                <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ $settings->footer_description }}</p>
            @endif
            <x-social-links tone="dark" class="mt-6" />
        </div>

        <nav aria-label="Navigasi footer" class="lg:col-span-2">
            <h2 class="text-sm font-semibold tracking-wide text-white">Jelajahi</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach (\App\Support\Nav::links() as $link)
                    <li><a href="{{ route($link['route']) }}" class="transition-colors hover:text-white">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="lg:col-span-3">
            <h2 class="text-sm font-semibold tracking-wide text-white">Layanan</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach ($footerServices as $s)
                    <li><a href="{{ route('services.show', $s) }}" class="transition-colors hover:text-white">{{ $s->title }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="lg:col-span-3">
            <h2 class="text-sm font-semibold tracking-wide text-white">Kontak</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @if ($waUrl)
                    <li><a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="flex items-start gap-2.5 hover:text-white"><x-brand-icon name="whatsapp" :size="16" class="mt-0.5 shrink-0" /><span>WhatsApp Admin: {{ $settings->whatsappDisplay() }}</span></a></li>
                @endif
                @if ($settings->email)
                    <li><a href="mailto:{{ $settings->email }}" class="flex items-start gap-2.5 break-all hover:text-white"><x-ui-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0" />{{ $settings->email }}</a></li>
                @endif
                @if ($settings->address)
                    <li class="flex items-start gap-2.5"><x-ui-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0" /><span class="whitespace-pre-line">{{ $settings->address }}</span></li>
                @endif
                @if ($settings->business_hours)
                    <li class="flex items-start gap-2.5"><x-ui-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0" /><span class="whitespace-pre-line">{{ $settings->business_hours }}</span></li>
                @endif
            </ul>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="container-page space-y-3 py-6 text-xs text-white/60">
            <p>Informasi di website ini bersifat edukatif dan tidak menggantikan konsultasi dengan tenaga profesional. Dalam kondisi darurat, hubungi 112 atau layanan kesehatan terdekat.</p>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} {{ $settings->brand_name }}. Hak cipta dilindungi.</p>
                <ul class="flex gap-5">
                    <li><a href="{{ route('privacy') }}" class="hover:text-white">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('terms') }}" class="hover:text-white">Syarat Layanan</a></li>
                </ul>
            </div>
        </div>
    </div>
</footer>
