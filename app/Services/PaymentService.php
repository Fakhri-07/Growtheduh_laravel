<?php

namespace App\Services;

use App\Enums\Counseling\BookingStatus;
use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Models\CounselingBooking;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;

/**
 * Checkout and payment for Premium membership and counseling bookings.
 *
 * Every amount is computed here from the database. pay() locks the
 * transaction row, so repeated clicks / concurrent requests fulfil the
 * purchase exactly once. The gateway is SIMULATED in this phase; swapping
 * in a real PaymentGateway does not change this class's callers.
 */
class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private MembershipService $memberships,
        private CounselingService $counseling,
        private RevenueShareService $revenue,
    ) {}

    /** Pending transaction for a Premium plan (reuses an open one for the same plan). */
    public function checkoutMembership(User $patient, MembershipPlan $plan): Transaction
    {
        if (! $patient->isPatient() || ! $patient->is_active) {
            throw new MembershipException('Membership hanya untuk akun pasien yang aktif.');
        }

        return DB::transaction(function () use ($patient, $plan) {
            User::query()->whereKey($patient->id)->lockForUpdate()->first();
            $plan = MembershipPlan::query()->whereKey($plan->id)->first();
            if (! $plan?->isPurchasable()) {
                throw new MembershipException('Paket membership ini sedang tidak tersedia untuk dibeli.');
            }

            $open = $patient->transactions()->where('type', TransactionType::Membership->value)
                ->where('membership_plan_id', $plan->id)->where('status', TransactionStatus::Pending->value)->latest('id')->first();
            if ($open && (float) $open->total === (float) $plan->priceBreakdown()['total']) {
                return $open;
            }
            $open?->forceFill(['status' => TransactionStatus::Cancelled, 'cancelled_at' => now()])->save(); // price changed → start fresh

            $b = $plan->priceBreakdown();

            return $this->newTransaction($patient, TransactionType::Membership, [
                'membership_plan_id' => $plan->id,
                'description' => $plan->name.' ('.$plan->durationLabel().')',
                'item_snapshot' => $plan->snapshot(),
                'subtotal' => $b['included'] ? $b['total'] : $b['base'],
                'discount_amount' => 0,
                'tax_included' => $b['included'],
                'tax_rate' => $b['rate'],
                'tax_amount' => $b['tax'],
                'total' => $b['total'],
            ]);
        });
    }

    /** Creates a pending booking + its pending transaction. */
    public function checkoutCounseling(User $patient, Service $service, User $doctor, string $date, string $time, int $sessions, ?string $notes = null): Transaction
    {
        return DB::transaction(function () use ($patient, $service, $doctor, $date, $time, $sessions, $notes) {
            $booking = $this->counseling->createBooking($patient, $service, $doctor, $date, $time, $sessions, $notes);

            return $this->newTransaction($patient, TransactionType::Counseling, [
                'counseling_booking_id' => $booking->id,
                'description' => "{$booking->serviceName()} · {$booking->doctorName()} · {$sessions} sesi",
                'item_snapshot' => $booking->pricing_snapshot + ['booking_reference' => $booking->reference, 'sessions' => $sessions, 'scheduled_at' => $booking->scheduled_at?->toDateTimeString()],
                'subtotal' => $booking->subtotal,
                'discount_amount' => $booking->discount_amount,
                'tax_included' => true, // counseling prices are final prices
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => $booking->total,
            ]);
        });
    }

    /**
     * "Bayar Sekarang". Idempotent: an already-paid transaction is returned as
     * is. Ownership is checked here as well as in the controller.
     */
    public function pay(Transaction $transaction, User $patient): Transaction
    {
        return DB::transaction(function () use ($transaction, $patient) {
            $tx = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            if ($tx->user_id !== $patient->id) {
                throw new MembershipException('Transaksi tidak ditemukan.');
            }
            if ($tx->isPaid()) {
                return $tx; // double click / refresh: nothing happens twice
            }
            if (! $tx->isPending()) {
                throw new MembershipException('Transaksi ini sudah '.mb_strtolower($tx->status->label()).' dan tidak dapat dibayar.');
            }

            if ($tx->type === TransactionType::Counseling) {
                $booking = CounselingBooking::query()->whereKey($tx->counseling_booking_id)->lockForUpdate()->first();
                if (! $booking || $booking->status !== BookingStatus::PendingPayment || $booking->payment_due_at?->isPast()) {
                    // The expiry job (counseling:expire-unpaid) marks it expired and frees the slot.
                    throw new MembershipException('Batas waktu pembayaran booking ini sudah lewat. Silakan buat booking baru.');
                }
            }

            $result = $this->gateway->charge($tx);
            if (! $result->successful) {
                // Recorded (not thrown) so the failed status is committed; the caller checks isPaid().
                $tx->forceFill(['status' => TransactionStatus::Failed, 'failed_at' => now(), 'gateway_reference' => $result->gatewayReference])->save();

                return $tx;
            }

            $tx->forceFill([
                'status' => TransactionStatus::Paid,
                'paid_at' => now(),
                'gateway' => $this->gateway->name(),
                'is_simulated' => $this->gateway->isSimulated(),
                'gateway_reference' => $result->gatewayReference,
            ])->save();

            if ($tx->type === TransactionType::Membership) {
                $subscription = $this->memberships->activatePurchase($tx);
                $tx->forceFill(['subscription_id' => $subscription->id])->save();
            } else {
                $this->counseling->confirmPaid($booking);
                $this->revenue->record($tx->fresh('booking'));
            }

            return $tx;
        });
    }

    /** Patient cancels an unpaid transaction (and its pending booking). */
    public function cancel(Transaction $transaction, User $patient): void
    {
        DB::transaction(function () use ($transaction, $patient) {
            $tx = Transaction::query()->whereKey($transaction->id)->where('user_id', $patient->id)->lockForUpdate()->firstOrFail();
            if (! $tx->isPending()) {
                throw new MembershipException('Hanya transaksi yang belum dibayar yang dapat dibatalkan.');
            }
            $tx->forceFill(['status' => TransactionStatus::Cancelled, 'cancelled_at' => now()])->save();
            CounselingBooking::query()->whereKey($tx->counseling_booking_id)->where('status', BookingStatus::PendingPayment->value)
                ->update(['status' => BookingStatus::Cancelled->value, 'cancelled_at' => now(), 'cancellation_reason' => 'Dibatalkan pasien sebelum pembayaran.']);
        });
    }

    private function newTransaction(User $patient, TransactionType $type, array $fields): Transaction
    {
        $tx = new Transaction;
        $tx->forceFill([
            'reference' => Transaction::newReference(),
            'user_id' => $patient->id,
            'type' => $type,
            'currency' => 'IDR',
            'payment_method' => 'simulated',
            'gateway' => $this->gateway->name(),
            'is_simulated' => $this->gateway->isSimulated(),
            'status' => TransactionStatus::Pending,
            ...$fields,
        ])->save();

        return $tx;
    }
}
