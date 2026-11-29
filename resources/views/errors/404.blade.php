<x-layouts.site title="Halaman tidak ditemukan" :noindex="true">
    <section class="flex min-h-[60vh] flex-col items-center justify-center px-4 py-20 text-center">
        <img src="{{ asset('images/leaf-mark.png') }}" alt="" width="72" height="72">
        <p class="mt-6 text-sm font-semibold tracking-[0.18em] text-brand uppercase">404</p>
        <h1 class="heading-display mt-3 text-3xl sm:text-4xl">Halaman tidak ditemukan</h1>
        <p class="mt-3 max-w-md text-muted">Halaman yang Anda cari mungkin telah dipindahkan atau tidak tersedia.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke beranda</a>
            <a href="{{ route('articles.index') }}" class="btn-outline">Baca artikel</a>
        </div>
    </section>
</x-layouts.site>
