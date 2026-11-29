{{-- The single login for patients, psychologists and admins. No role picker: the account's role decides the dashboard. --}}
<x-auth-shell
    title="Masuk"
    heading="Selamat Datang Kembali!"
    intro="Masuk untuk mengakses akun GROWTHEDUH Anda."
    :points="[
        'Satu halaman masuk untuk pasien, psikolog, dan admin',
        'Dashboard ditentukan otomatis sesuai jenis akun Anda',
        'Data akun Anda tersimpan dengan aman',
    ]">

    <h2 class="heading-display text-2xl sm:text-3xl">Masuk ke akun</h2>
    <p class="mt-2 text-sm text-muted">
        Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand underline-offset-2 hover:underline">Daftar di sini.</a>
    </p>

    <x-flash class="mt-6" />

    <form method="post" action="{{ route('login.store') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                placeholder="Masukkan alamat email Anda"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="input @error('email') border-danger @enderror">
            <x-field-error name="email" />
        </div>

        <x-password-input placeholder="Masukkan kata sandi Anda" />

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

    <div class="mt-8 flex items-start gap-3 rounded-xl bg-canvas px-4 py-3 text-sm text-muted">
        <x-ui-icon name="layout-dashboard" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />
        <p>Dashboard Anda akan ditentukan otomatis setelah masuk. Akun psikolog dibuat dan diverifikasi oleh admin GROWTHEDUH.</p>
    </div>
</x-auth-shell>
