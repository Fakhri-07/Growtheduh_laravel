<?php

namespace App\Services\Payments;

final class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $gatewayReference = null,
        public readonly ?string $message = null,
    ) {}
}
