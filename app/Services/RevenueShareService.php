<?php

namespace App\Services;

use App\Enums\Payments\TransactionType;
use App\Models\DoctorEarning;
use App\Models\RevenueSharingRule;
use App\Models\Transaction;

/**
 * Splits counseling revenue between psychologist and GROWTHEDUH.
 *
 * Rule precedence (active rules only):
 *   1. psychologist + service   2. psychologist   3. service   4. global
 * Without any rule, 100% is recorded for the platform and flagged so the
 * admin can add a rule. Each paid counseling transaction gets ONE frozen
 * snapshot; later rule edits never change it. Membership revenue is never
 * split and never recorded here. No payouts exist (accounting only).
 */
class RevenueShareService
{
    public function ruleFor(?int $doctorId, ?int $serviceId): ?RevenueSharingRule
    {
        $candidates = [];
        if ($doctorId && $serviceId) {
            $candidates[] = [$doctorId, $serviceId];
        }
        if ($doctorId) {
            $candidates[] = [$doctorId, null];
        }
        if ($serviceId) {
            $candidates[] = [null, $serviceId];
        }
        $candidates[] = [null, null];

        foreach ($candidates as [$d, $s]) {
            $rule = RevenueSharingRule::query()->where('is_active', true)
                ->when($d, fn ($q) => $q->where('doctor_id', $d), fn ($q) => $q->whereNull('doctor_id'))
                ->when($s, fn ($q) => $q->where('service_id', $s), fn ($q) => $q->whereNull('service_id'))
                ->latest('id')->first();
            if ($rule) {
                return $rule;
            }
        }

        return null;
    }

    /** @return array{doctor_share: float, platform_share: float, doctor_percentage: float, platform_percentage: float} */
    public static function split(float $gross, float $doctorPercentage): array
    {
        $doctorShare = round($gross * $doctorPercentage / 100, 2);

        return [
            'doctor_share' => $doctorShare,
            'platform_share' => round($gross - $doctorShare, 2), // remainder → totals always match the gross
            'doctor_percentage' => $doctorPercentage,
            'platform_percentage' => round(100 - $doctorPercentage, 2),
        ];
    }

    /** Records the split for a paid counseling transaction (idempotent). Call inside the payment DB transaction. */
    public function record(Transaction $transaction): ?DoctorEarning
    {
        if ($transaction->type !== TransactionType::Counseling || ! $transaction->isPaid()) {
            return null;
        }
        if ($existing = DoctorEarning::query()->where('transaction_id', $transaction->id)->first()) {
            return $existing;
        }

        $booking = $transaction->booking;
        $rule = $this->ruleFor($booking?->doctor_id, $booking?->service_id);
        $gross = (float) $transaction->total; // what the patient paid (after any Premium discount)
        $parts = self::split($gross, $rule ? (float) $rule->doctor_percentage : 0.0);

        $earning = new DoctorEarning;
        $earning->forceFill([
            'transaction_id' => $transaction->id,
            'counseling_booking_id' => $booking?->id,
            'doctor_id' => $booking?->doctor_id,
            'revenue_sharing_rule_id' => $rule?->id,
            'rule_snapshot' => $rule
                ? ['id' => $rule->id, 'name' => $rule->name, 'scope' => $rule->scopeLabel(), 'doctor_percentage' => (string) $rule->doctor_percentage, 'platform_percentage' => (string) $rule->platform_percentage]
                : ['id' => null, 'name' => 'Belum ada aturan bagi hasil (100% platform)', 'scope' => null],
            'gross_amount' => $gross,
            ...$parts,
            'status' => 'recorded',
            'is_simulated' => $transaction->is_simulated,
            'calculated_at' => now(),
        ])->save();

        return $earning;
    }
}
