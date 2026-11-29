{{-- Mobile/tablet header (below lg). Desktop uses the sidebar + top bar. --}}
@props(['waUrl' => null])
<header class="site-header sticky top-0 z-40 border-b border-line/70 bg-white/90 backdrop-blur lg:hidden">
    <div class="container-page flex h-20 items-center justify-between gap-4">
        <a href="{{ route('home') }}" aria-label="{{ $settings->brand_name }} — kembali ke beranda" class="inline-flex shrink-0">
            <img src="{{ $settings->logoUrl() }}" alt="Logo {{ $settings->brand_name }}" width="105" height="60" class="h-[60px] w-auto">
        </a>
        <div class="flex items-center gap-2">
            <div class="hidden md:block"><x-wa-button :href="$waUrl" size="sm" /></div>
            @auth
                <a href="{{ auth()->user()->dashboardUrl() }}" aria-label="Buka dashboard"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-line bg-brand-soft text-brand-dark transition-colors hover:bg-white">
                    <x-ui-icon name="layout-dashboard" class="h-5 w-5" />
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-outline px-4 py-2"><x-ui-icon name="log-in" class="h-4 w-4" /> Masuk</a>
            @endauth
            <button type="button" data-menu-button aria-expanded="false" aria-controls="menu-mobile" aria-label="Buka menu"
                class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-line bg-white text-ink transition-colors hover:bg-brand-soft">
                <span data-icon-open><x-ui-icon name="menu" class="h-5 w-5" /></span>
                <span data-icon-close hidden><x-ui-icon name="x" class="h-5 w-5" /></span>
            </button>
        </div>
    </div>

    <div id="menu-mobile" hidden class="fixed inset-x-0 top-20 bottom-0 z-40 overflow-y-auto border-t border-line bg-white">
        <nav aria-label="Navigasi seluler" class="container-page py-6">
            <ul class="flex flex-col gap-1">
                @foreach (\App\Support\Nav::links() as $link)
                    @php $active = \App\Support\Nav::active($link['route']); @endphp
                    <li>
                        <a href="{{ route($link['route']) }}" @if ($active) aria-current="page" @endif
                            class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-base font-medium {{ $active ? 'bg-brand-soft text-brand-dark' : 'text-ink hover:bg-canvas' }}">
                            <x-site-icon :name="$link['icon']" class="h-5 w-5 {{ $active ? 'text-brand' : 'text-ink/45' }}" />
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6 space-y-4 border-t border-line pt-6">
                <x-auth-nav variant="mobile" />
                <x-wa-button :href="$waUrl" size="lg" :full="true" />
            </div>
        </nav>
    </div>
</header>
