<?php

namespace App\Support;

/** WhatsApp link helpers. The number always comes from site settings. */
class WhatsApp
{
    /** Normalises Indonesian numbers to international format without "+". */
    public static function normalize(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }
        $digits = preg_replace('/[^\d+]/', '', $raw);
        $digits = ltrim($digits, '+');
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^\d{8,15}$/', $digits) ? $digits : null;
    }

    /** wa.me link, or null when the number is missing/invalid (never a broken link). */
    public static function url(?string $number, ?string $message = null): ?string
    {
        $n = self::normalize($number);
        if (! $n) {
            return null;
        }
        $text = trim((string) $message);

        return $text === '' ? "https://wa.me/{$n}" : "https://wa.me/{$n}?text=".rawurlencode($text);
    }

    public static function serviceMessage(string $serviceTitle): string
    {
        return "Halo GROWTHEDUH, saya ingin bertanya mengenai layanan {$serviceTitle}. Boleh saya mendapatkan informasi lebih lanjut?";
    }
}
