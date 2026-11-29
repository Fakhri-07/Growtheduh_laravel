{{-- Contact block: invitation panel + Instagram, TikTok, Email, Lokasi cards. --}}
@php
    $socials = collect($settings->socials())->keyBy('key');
    $details = collect([
        $socials->get('instagram') ? ['brand' => 'instagram', 'label' => 'Instagram', 'value' => $socials['instagram']['handle'], 'href' => $socials['instagram']['url']] : null,
        $socials->get('tiktok') ? ['brand' => 'tiktok', 'label' => 'TikTok', 'value' => $socials['tiktok']['handle'], 'href' => $socials['tiktok']['url']] : null,
        $settings->email ? ['icon' => 'mail', 'label' => 'Email', 'value' => $settings->email, 'href' => 'mailto:'.$settings->email] : null,
        ['icon' => 'map-pin', 'label' => 'Lokasi', 'value' => $settings->address ?: 'Layanan online & offline', 'href' => $settings->maps_url],
    ])->filter();
@endphp
<div data-reveal class="grid overflow-hidden rounded-3xl border border-line bg-white shadow-soft lg:grid-cols-12">
    <div class="relative overflow-hidden bg-gradient-to-br from-brand via-brand to-brand-dark p-8 text-white sm:p-10 lg:col-span-5">
        <x-leaf class="absolute top-6 right-6 text-leaf/40" :size="36" :rotate="-20" />
        <div aria-hidden="true" class="anim-breathe absolute -bottom-16 -left-10 h-48 w-48 rounded-full bg-leaf/25 blur-3xl"></div>
        <div class="relative flex h-14 w-14 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/25"><x-site-icon name="send" class="h-6 w-6" /></div>
        <h2 id="kontak" class="relative mt-8 font-display text-3xl leading-tight">Mari Bertumbuh Bersama!</h2>
        <p class="relative mt-3 max-w-sm text-sm leading-relaxed text-white/75">Ikuti dan hubungi {{ $settings->brand_name }} melalui kanal berikut untuk informasi layanan dan edukasi seputar psikologi.</p>
    </div>

    <ul data-stagger class="grid content-center gap-3 p-6 sm:grid-cols-2 sm:p-8 lg:col-span-7">
        @foreach ($details as $d)
            @php
                $external = $d['href'] && str_starts_with($d['href'], 'http');
                $tag = $d['href'] ? 'a' : 'div';
            @endphp
            <li>
                <{{ $tag }} @if ($d['href']) href="{{ $d['href'] }}" @endif @if ($external) target="_blank" rel="noopener noreferrer" @endif
                    class="group flex items-center gap-3 rounded-2xl border border-line p-4 transition duration-300 hover:-translate-y-0.5 hover:border-brand/30 hover:shadow-soft">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand transition duration-300 group-hover:bg-brand group-hover:text-white">
                        @isset($d['brand'])<x-brand-icon :name="$d['brand']" :size="20" />@else<x-ui-icon :name="$d['icon']" class="h-5 w-5" />@endisset
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-medium text-muted">{{ $d['label'] }}</span>
                        <span class="block text-sm font-medium text-ink [overflow-wrap:anywhere]">{{ $d['value'] }}</span>
                    </span>
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
</div>
