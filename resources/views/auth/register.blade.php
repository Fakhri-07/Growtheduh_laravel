<x-auth-shell
    title="Daftar Akun Pasien"
    badge="Akun Pasien"
    heading="Buat akun pasien"
    intro="Daftar gratis untuk menyimpan profil Anda di GROWTHEDUH. Data Anda hanya digunakan untuk keperluan layanan."
    :points="['Pendaftaran gratis dan cepat', 'Data kontak hanya terlihat oleh Anda dan admin', 'Tidak ada data diagnosis yang disimpan']">

    <h2 class="heading-display text-2xl sm:text-3xl">Daftar sebagai pasien</h2>
    <p class="mt-2 text-sm text-muted">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand underline-offset-2 hover:underline">Masuk di sini</a>
    </p>

    <form method="post" action="{{ route('register.store') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <div>
            <label for="name" class="label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="120"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                class="input @error('name') border-danger @enderror">
            <x-field-error name="name" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" placeholder="nama@email.com"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="input @error('email') border-danger @enderror">
                <x-field-error name="email" />
            </div>
            <div>
                <label for="phone" class="label">Nomor HP / WhatsApp</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel" placeholder="081234567890"
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                    class="input @error('phone') border-danger @enderror">
                <x-field-error name="phone" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-password-input autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." />
            <x-password-input name="password_confirmation" label="Ulangi kata sandi" autocomplete="new-password" />
        </div>

        <div>
            <label class="flex items-start gap-3 text-sm text-ink/80">
                <input type="checkbox" name="terms" value="1" @checked(old('terms')) required class="mt-0.5 h-4 w-4 rounded accent-brand">
                <span>Saya menyetujui <a href="{{ route('terms') }}" target="_blank" class="font-medium text-brand underline underline-offset-2">Syarat Layanan</a> dan <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-brand underline underline-offset-2">Kebijakan Privasi</a> GROWTHEDUH.</span>
            </label>
            <x-field-error name="terms" />
        </div>

        <x-submit-button class="w-full py-3" loading="Membuat akun…">
            <x-ui-icon name="user-plus" class="h-4 w-4" /> Buat akun
        </x-submit-button>
    </form>
</x-auth-shell>
