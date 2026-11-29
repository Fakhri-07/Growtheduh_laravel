<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Shared validation rules and Indonesian messages for account forms. */
class AccountRules
{
    public static function name(): array
    {
        return ['required', 'string', 'min:2', 'max:120'];
    }

    public static function email(?int $ignoreUserId = null): array
    {
        return ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($ignoreUserId)];
    }

    /** Indonesian mobile numbers: 08…, 628… or +628…, 10–15 digits. */
    public static function phone(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'];
    }

    public static function password(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()];
    }

    /** Strip spaces, dashes, dots and brackets typed in phone numbers. */
    public static function normalizePhone(mixed $phone): ?string
    {
        $phone = preg_replace('/[\s\-().]/', '', (string) $phone);

        return $phone === '' ? null : $phone;
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Gunakan nomor HP Indonesia yang valid, contoh: 081234567890.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            // Strength messages (min / letters / numbers) come from lang/id/validation.php.
            'current_password.required' => 'Masukkan kata sandi Anda saat ini.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'terms.accepted' => 'Anda perlu menyetujui Syarat Layanan dan Kebijakan Privasi.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'birth_date.after' => 'Tanggal lahir tidak valid.',
            'city.max' => 'Kota maksimal 100 karakter.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
