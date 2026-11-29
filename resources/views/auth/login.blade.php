@php
    $isDoctor = $portal === 'doctor';
    $action = $isDoctor ? route('doctor.login.store') : route('login.store');
@endphp
<x-auth-shell
    :portal="$portal"
    :title="$isDoctor ? 'Masuk Psikolog' : 'Masuk'"
    :heading="$isDoctor ? 'Portal Psikolog GROWTHEDUH' : 'Selamat datang kembali'"
    :intro="$isDoctor
        ? 'Khusus untuk psikolog yang akunnya telah dibuat dan diverifikasi oleh admin GROWTHEDUH.'
        : 'Masuk ke akun Anda untuk melihat dan mengelola profil di GROWTHEDUH.'"
    :points="$isDoctor
        ? ['Akun dibuat dan diverifikasi oleh admin', 'Kelola profil profesional Anda', 'Status verifikasi selalu terlihat']
        : ['Kelola data profil Anda dengan aman', 'Informasi pribadi tidak ditampilkan publik', 'Hubungi admin kapan saja via WhatsApp']">

    <h2 class="heading-display text-2xl sm:text-3xl">{{ $isDoctor ? 'Masuk sebagai psikolog' : 'Masuk ke akun' }}</h2>
    <p class="mt-2 text-sm text-muted">
        @if ($isDoctor)
            Belum punya akun psikolog? Akun dibuat oleh admin — silakan hubungi admin GROWTHEDUH.
        @else
            Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand underline-offset-2 hover:underline">Daftar sebagai pasien</a>
        @endif
    </p>

    <x-flash class="mt-6" />

    <form method="post" action="{{ $action }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                placeholder="nama@email.com"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="input @error('email') border-danger @enderror">
            <x-field-error name="email" />
        </div>

        <x-password-input />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2.5 text-sm text-ink/80">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded accent-brand">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-dark hover:underline">Lupa kata sandi?</a>
        </div>

        <x-submit-button class="w-full py-3" loading="Memeriksa…">
            <x-ui-icon name="log-in" class="h-4 w-4" /> Masuk
        </x-submit-button>
    </form>

    <div class="mt-8 border-t border-line pt-6 text-sm text-muted">
        @if ($isDoctor)
            Anda pasien? <a href="{{ route('login') }}" class="font-semibold text-brand-dark hover:underline">Masuk di halaman pasien</a>
        @else
            <span class="inline-flex items-center gap-1.5"><x-ui-icon name="stethoscope" class="h-4 w-4 text-brand" /> Anda psikolog GROWTHEDUH?</span>
            <a href="{{ route('doctor.login') }}" class="font-semibold text-brand-dark hover:underline">Masuk di portal psikolog</a>
        @endif
    </div>
</x-auth-shell>
