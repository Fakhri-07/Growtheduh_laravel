@props(['title' => null, 'description' => null, 'ogImage' => null, 'ogType' => 'website', 'canonical' => null, 'noindex' => false])
@php
    $siteName = $settings->brand_name;
    $defaultTitle = 'GROWTHEDUH | Layanan Psikologi dan Pengembangan Diri';
    $defaultDescription = 'GROWTHEDUH menyediakan layanan psikologi, konseling, asesmen, dan edukasi pengembangan diri dengan pendekatan profesional, hangat, dan empatik.';
    $pageTitle = isset($title) && $title ? $title.' | '.$siteName : $defaultTitle;
    $pageDescription = $description ?? $defaultDescription;
    $ogImage = $ogImage ?? asset('images/og-default.png');
    $canonical = $canonical ?? url()->current();
    $waUrl = $settings->whatsappUrl();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2f6b4f">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if (! empty($noindex))
        <meta name="robots" content="noindex">
    @endif
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh bg-canvas text-ink antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-white">Lewati ke konten</a>

    <div class="min-h-dvh lg:flex lg:items-start lg:gap-4 lg:p-4">
        <x-sidebar :wa-url="$waUrl" />

        <div class="flex min-h-dvh min-w-0 flex-1 flex-col bg-canvas lg:min-h-[calc(100dvh-2rem)] lg:overflow-clip lg:rounded-[2rem] lg:border lg:border-line lg:shadow-soft">
            <x-navbar :wa-url="$waUrl" />

            {{-- Desktop top bar --}}
            <div class="site-header sticky top-0 z-30 hidden items-center justify-between gap-6 border-b border-line/70 bg-white/85 px-8 py-4 backdrop-blur lg:flex">
                <p class="truncate text-sm text-muted">
                    <span class="font-semibold text-brand-dark">{{ $siteName }}</span>
                    @if ($settings->tagline)<span class="hidden xl:inline"> · {{ $settings->tagline }}</span>@endif
                </p>
                <div class="flex shrink-0 items-center gap-3">
                    @if ($settings->email)
                        <a href="mailto:{{ $settings->email }}" class="hidden items-center gap-2 rounded-full px-3 py-2 text-sm text-ink/70 transition hover:bg-canvas hover:text-ink xl:inline-flex">
                            <x-ui-icon name="mail" class="h-4 w-4" /> {{ $settings->email }}
                        </a>
                    @endif
                    <x-wa-button :href="$waUrl" size="sm" class="shadow-soft" />
                    <span aria-hidden="true" class="h-6 w-px bg-line"></span>
                    <x-auth-nav variant="desktop" />
                </div>
            </div>

            <main id="konten" class="page-in flex-1">
                {{ $slot }}
            </main>

            <x-footer :wa-url="$waUrl" />
        </div>
    </div>

    @if ($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Konsultasi via WhatsApp (membuka WhatsApp di tab baru)"
            class="wa-pulse anim-rise group fixed right-4 bottom-4 isolate z-30 inline-flex items-center gap-2 rounded-full bg-[#1f8f4e] p-3.5 text-white shadow-lift transition duration-200 hover:-translate-y-0.5 hover:bg-[#187a42] sm:right-6 sm:bottom-6 sm:px-5"
            style="--delay: 1200ms">
            <x-brand-icon name="whatsapp" :size="24" />
            <span class="hidden text-sm font-semibold sm:inline">Chat Admin</span>
        </a>
    @endif

    @stack('scripts')
</body>
</html>
