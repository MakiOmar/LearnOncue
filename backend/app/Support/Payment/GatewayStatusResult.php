<?php

namespace App\Support\Payment;

class GatewayStatusResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $orderStatus = null,
        public readonly ?float $orderAmount = null,
        public readonly ?float $paymentAmount = null,
        public readonly ?float $fees = null,
        public readonly ?string $referenceNumber = null,
        public readonly ?string $paymentReference = null,
        public readonly ?string $errorCode = null,
        public readonly bool $transient = false,
        public readonly array $raw = [],
    ) {
    }

    public function isPaid(): bool
    {
        return strtoupper((string) $this->orderStatus) === 'PAID';
    }

    public function isUnpaid(): bool
    {
        return in_array(strtoupper((string) $this->orderStatus), ['NEW', 'UNPAID'], true);
    }
}
