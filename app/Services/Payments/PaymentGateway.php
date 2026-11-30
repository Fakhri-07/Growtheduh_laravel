<?php

namespace App\Services\Payments;

use App\Models\Transaction;

/**
 * The seam for a real payment provider. Today the app is bound to
 * SimulatedPaymentGateway (AppServiceProvider). A future Midtrans/Xendit
 * gateway implements this interface (plus a webhook that calls
 * PaymentService::markPaid) without touching bookings or memberships.
 */
interface PaymentGateway
{
    /** Short machine name stored on the transaction, e.g. "simulated". */
    public function name(): string;

    /** Whether transactions from this gateway are simulations (no money moves). */
    public function isSimulated(): bool;

    /** Attempt to charge a pending transaction. */
    public function charge(Transaction $transaction): PaymentResult;
}
