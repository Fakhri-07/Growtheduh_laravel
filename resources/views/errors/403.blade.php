<x-layouts.site title="Akses ditolak" :noindex="true">
    <section class="flex min-h-[60vh] flex-col items-center justify-center px-4 py-20 text-center">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-brand-soft text-brand"><x-ui-icon name="lock" class="h-8 w-8" /></span>
        <p class="mt-6 text-sm font-semibold tracking-[0.18em] text-brand uppercase">403</p>
        <h1 class="heading-display mt-3 text-3xl sm:text-4xl">Akses ditolak</h1>
        <p class="mt-3 max-w-md text-muted">{{ $exception?->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @auth
                <a href="{{ auth()->user()->dashboardUrl() }}" class="btn-primary"><x-ui-icon name="layout-dashboard" class="h-4 w-4" /> Ke dashboard saya</a>
            @endauth
            <a href="{{ route('home') }}" class="btn-outline"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke beranda</a>
        </div>
    </section>
</x-layouts.site>
