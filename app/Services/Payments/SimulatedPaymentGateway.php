<?php

namespace App\Services\Payments;

use App\Models\Transaction;
use Illuminate\Support\Str;

/**
 * DEVELOPMENT ONLY: always "succeeds" without contacting any provider and
 * without collecting card, bank, OTP or any other payment credentials.
 */
class SimulatedPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function isSimulated(): bool
    {
        return true;
    }

    public function charge(Transaction $transaction): PaymentResult
    {
        return new PaymentResult(true, 'SIM-'.Str::upper(Str::random(10)), 'Simulasi pembayaran berhasil.');
    }
}
