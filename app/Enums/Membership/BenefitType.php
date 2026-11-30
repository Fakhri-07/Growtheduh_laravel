<?php

namespace App\Enums\Membership;

enum BenefitType: string
{
    case ServiceDiscount = 'service_discount';
    case ExclusiveContent = 'exclusive_content';
    case PriorityBooking = 'priority_booking';
    case Promotion = 'promotion';
    case ExtraDuration = 'extra_duration';

    public function label(): string
    {
        return match ($this) {
            self::ServiceDiscount => 'Diskon layanan konseling',
            self::ExclusiveContent => 'Materi edukasi eksklusif',
            self::PriorityBooking => 'Prioritas jadwal konsultasi',
            self::Promotion => 'Promo khusus Premium',
            self::ExtraDuration => 'Tambahan durasi konseling',
        };
    }

    /**
     * Benefits the application can actually deliver today. Others can be
     * configured and shown, but are labelled as not yet available.
     */
    public function isSupported(): bool
    {
        return match ($this) {
            self::ServiceDiscount, self::ExclusiveContent, self::Promotion => true,
            self::PriorityBooking, self::ExtraDuration => false, // no booking/scheduling system yet
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label().($s->isSupported() ? '' : ' (belum tersedia)')])->all();
    }
}
