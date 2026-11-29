<x-auth-shell
    title="Buat Kata Sandi Baru"
    heading="Buat kata sandi baru"
    intro="Gunakan kata sandi yang kuat dan belum pernah Anda pakai di situs lain.">

    <h2 class="heading-display text-2xl sm:text-3xl">Kata sandi baru</h2>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" inputmode="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="input @error('email') border-danger @enderror">
            <x-field-error name="email" />
        </div>

        <x-password-input label="Kata sandi baru" autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." autofocus />
        <x-password-input name="password_confirmation" label="Ulangi kata sandi baru" autocomplete="new-password" />

        <x-submit-button class="w-full py-3" loading="Menyimpan…">
            <x-ui-icon name="key-round" class="h-4 w-4" /> Simpan kata sandi
        </x-submit-button>
    </form>
</x-auth-shell>
