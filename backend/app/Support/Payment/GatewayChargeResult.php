<?php

namespace App\Support\Payment;

class GatewayChargeResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $referenceNumber = null,
        public readonly ?string $orderStatus = null,
        public readonly ?float $fees = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly bool $timeout = false,
        public readonly array $raw = [],
    ) {
    }
}
