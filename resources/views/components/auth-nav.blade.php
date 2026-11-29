{{--
    Account links in the site header.
    variant="desktop": compact row in the top bar (lg+).
    variant="mobile":  full-width block inside the mobile menu.
--}}
@props(['variant' => 'desktop'])
@php
    $user = auth()->user();
    $roleLabel = $user ? ($user->isAdmin() ? 'Admin' : $user->role?->label()) : null;
    $initial = $user ? mb_strtoupper(mb_substr($user->name, 0, 1)) : null;
@endphp

@if ($variant === 'desktop')
    <div class="flex items-center gap-2">
        @auth
            <a href="{{ $user->dashboardUrl() }}" class="group flex items-center gap-2.5 rounded-full py-1 pr-3 pl-1 transition hover:bg-canvas" title="Buka dashboard">
                <span aria-hidden="true" class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-soft text-sm font-semibold text-brand-dark ring-1 ring-brand/15">{{ $initial }}</span>
                <span class="hidden max-w-[10rem] flex-col leading-tight xl:flex">
                    <span class="truncate text-sm font-semibold text-ink">{{ $user->name }}</span>
                    <span class="text-[11px] text-muted">{{ $roleLabel }}</span>
                </span>
            </a>
            <a href="{{ $user->dashboardUrl() }}" class="btn-outline px-4 py-2">
                <x-ui-icon name="layout-dashboard" class="h-4 w-4" /> Dashboard
            </a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-ghost px-3 py-2" aria-label="Keluar dari akun">
                    <x-ui-icon name="log-out" class="h-4 w-4" /><span class="hidden xl:inline">Keluar</span>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="btn-ghost px-4 py-2"><x-ui-icon name="log-in" class="h-4 w-4" /> Masuk</a>
            <a href="{{ route('register') }}" class="btn-outline px-4 py-2"><x-ui-icon name="user-plus" class="h-4 w-4" /> Daftar</a>
        @endauth
    </div>
@else
    <div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-canvas p-4']) }}>
        @auth
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-soft font-semibold text-brand-dark ring-1 ring-brand/15">{{ $initial }}</span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-ink">{{ $user->name }}</p>
                    <p class="text-sm text-muted">{{ $roleLabel }}</p>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="{{ $user->dashboardUrl() }}" class="btn-primary"><x-ui-icon name="layout-dashboard" class="h-4 w-4" /> Dashboard</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-outline w-full"><x-ui-icon name="log-out" class="h-4 w-4" /> Keluar</button>
                </form>
            </div>
        @else
            <p class="text-sm text-muted">Masuk untuk mengelola profil Anda.</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="{{ route('login') }}" class="btn-outline"><x-ui-icon name="log-in" class="h-4 w-4" /> Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary"><x-ui-icon name="user-plus" class="h-4 w-4" /> Daftar</a>
            </div>
            <a href="{{ route('doctor.login') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-brand-dark hover:underline">
                <x-ui-icon name="stethoscope" class="h-4 w-4" /> Masuk sebagai psikolog
            </a>
        @endauth
    </div>
@endif
