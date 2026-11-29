<section class="card p-6 sm:p-8" aria-labelledby="judul-kata-sandi">
    <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand"><x-ui-icon name="key-round" class="h-5 w-5" /></span>
        <div>
            <h2 id="judul-kata-sandi" class="text-lg font-semibold text-ink">Ubah kata sandi</h2>
            <p class="text-sm text-muted">Masukkan kata sandi saat ini untuk keamanan.</p>
        </div>
    </div>

    <form method="post" action="{{ route('account.password') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        @method('put')
        <x-password-input name="current_password" id="current_password" label="Kata sandi saat ini" bag="updatePassword" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-password-input id="new_password" label="Kata sandi baru" autocomplete="new-password" bag="updatePassword" hint="Minimal 8 karakter, berisi huruf dan angka." />
            <x-password-input name="password_confirmation" id="new_password_confirmation" label="Ulangi kata sandi baru" autocomplete="new-password" bag="updatePassword" />
        </div>
        <x-submit-button loading="Menyimpan…">Simpan kata sandi</x-submit-button>
    </form>
</section>
