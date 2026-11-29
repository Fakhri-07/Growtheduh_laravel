{{-- Patient review form (only rendered for signed-in patients). Needs $doctors, $serviceOptions, $user. --}}
<form method="post" action="{{ route('patient.reviews.store') }}" class="space-y-6" data-loading-form novalidate>
    @csrf
    <div class="flex gap-3 rounded-xl border border-[#f3d9b1] bg-[#fff8ec] p-4 text-sm leading-relaxed text-ink/80">
        <x-ui-icon name="shield-check" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-bud" />
        <p>Demi privasi Anda, mohon <strong>tidak menuliskan</strong> nama lengkap, nomor telepon, diagnosis, atau detail kondisi pribadi. Gunakan nama samaran bila perlu. Ulasan akan ditinjau sebelum dipublikasikan.</p>
    </div>

    @if ($errors->any())
        <p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-danger">Periksa kembali isian yang ditandai di bawah.</p>
    @endif

    <div>
        <label for="doctor_id" class="label">Pilih psikolog <span class="text-danger">*</span></label>
        <select id="doctor_id" name="doctor_id" required class="input @error('doctor_id') border-danger @enderror"
            @error('doctor_id') aria-invalid="true" aria-describedby="doctor_id-error" @enderror>
            <option value="" disabled @selected(! old('doctor_id'))>— Pilih psikolog yang ingin Anda ulas —</option>
            @foreach ($doctors as $doctor)
                <option value="{{ $doctor->id }}" @selected((int) old('doctor_id') === $doctor->id)>
                    {{ $doctor->name }}@if ($doctor->doctorProfile?->specialization) — {{ $doctor->doctorProfile->specialization }}@endif
                </option>
            @endforeach
        </select>
        <x-field-error name="doctor_id" />
    </div>

    <div>
        <label for="display_name" class="label">Nama tampilan atau nama samaran <span class="text-danger">*</span></label>
        <input id="display_name" name="display_name" value="{{ old('display_name', \Illuminate\Support\Str::of($user->name)->before(' ')->limit(60, '')) }}" required minlength="2" maxlength="60" autocomplete="nickname" placeholder="contoh: Ibu R."
            class="input @error('display_name') border-danger @enderror">
        <p class="hint">Nama ini yang ditampilkan di website, bukan nama akun Anda.</p>
        <x-field-error name="display_name" />
    </div>

    <fieldset data-rating>
        <legend class="label">Rating <span class="text-danger">*</span></legend>
        <div class="flex items-center gap-3">
            <div class="flex gap-1">
                @foreach (range(1, 5) as $n)
                    <label class="cursor-pointer">
                        <input type="radio" name="rating" value="{{ $n }}" @checked((int) old('rating') === $n) class="peer sr-only" required>
                        <span class="sr-only">{{ $n }} bintang</span>
                        <x-ui-icon name="star" data-star class="h-[30px] w-[30px]" stroke-width="1.5" />
                    </label>
                @endforeach
            </div>
            <span data-rating-caption class="text-sm text-muted" aria-live="polite">Pilih rating</span>
        </div>
        <x-field-error name="rating" />
    </fieldset>

    <div>
        <label for="content" class="label">Ulasan <span class="text-danger">*</span></label>
        <textarea id="content" name="content" required minlength="10" maxlength="1500" rows="5" data-count="content-count" placeholder="Ceritakan pengalaman Anda secara umum…"
            class="input resize-y @error('content') border-danger @enderror">{{ old('content') }}</textarea>
        <p id="content-count" class="hint text-right">0/1500</p>
        <x-field-error name="content" />
    </div>

    <div>
        <label for="service_category" class="label">Layanan yang digunakan <span class="font-normal text-muted">(opsional)</span></label>
        <select id="service_category" name="service_category" class="input">
            <option value="">Tidak ingin menyebutkan</option>
            @foreach ($serviceOptions as $s)
                <option value="{{ $s }}" @selected(old('service_category') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>

    {{-- Honeypot (hidden from people and assistive tech) --}}
    <div aria-hidden="true" class="absolute -left-[9999px] h-0 w-0 overflow-hidden">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="space-y-3">
        <label class="flex items-start gap-3 text-sm text-ink/80">
            <input type="checkbox" name="claims_client" value="1" @checked(old('claims_client')) class="mt-0.5 h-4 w-4 rounded accent-brand">
            <span>Saya pernah menggunakan layanan GROWTHEDUH. <span class="text-muted">(Label “klien terverifikasi” hanya diberikan oleh admin setelah verifikasi.)</span></span>
        </label>
        <label class="flex items-start gap-3 text-sm text-ink/80">
            <input type="checkbox" name="consent" value="1" @checked(old('consent')) required class="mt-0.5 h-4 w-4 rounded accent-brand">
            <span>Saya menyetujui ulasan ini ditampilkan secara publik di website GROWTHEDUH setelah ditinjau, sesuai <a href="{{ route('privacy') }}" class="font-medium text-brand underline underline-offset-2">Kebijakan Privasi</a>. <span class="text-danger">*</span></span>
        </label>
        <x-field-error name="consent" />
    </div>

    <x-submit-button class="w-full py-3 sm:w-auto" loading="Mengirim…">
        <x-ui-icon name="send" class="h-4 w-4" /> Kirim Ulasan
    </x-submit-button>
</form>
