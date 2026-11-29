<x-auth-shell
    title="Lupa Kata Sandi"
    heading="Lupa kata sandi?"
    intro="Tidak masalah. Masukkan email akun Anda dan kami akan mengirim tautan untuk membuat kata sandi baru.">

    <h2 class="heading-display text-2xl sm:text-3xl">Atur ulang kata sandi</h2>
    <p class="mt-2 text-sm text-muted">Berlaku untuk akun pasien dan psikolog. Tautan berlaku selama 60 menit.</p>

    <x-flash class="mt-6" />

    <form method="post" action="{{ route('password.email') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="nama@email.com"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="input @error('email') border-danger @enderror">
            <x-field-error name="email" />
        </div>

        <x-submit-button class="w-full py-3" loading="Mengirim…">
            <x-ui-icon name="mail" class="h-4 w-4" /> Kirim tautan atur ulang
        </x-submit-button>
    </form>

    <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 border-t border-line pt-6 text-sm">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-dark hover:underline"><x-ui-icon name="arrow-left" class="h-4 w-4" /> Masuk pasien</a>
        <a href="{{ route('doctor.login') }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-dark hover:underline"><x-ui-icon name="stethoscope" class="h-4 w-4" /> Masuk psikolog</a>
    </div>
</x-auth-shell>
