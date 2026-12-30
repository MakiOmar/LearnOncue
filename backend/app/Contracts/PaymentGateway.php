<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Models\User;
use App\Support\Payment\GatewayChargeResult;
use App\Support\Payment\GatewayStatusResult;

interface PaymentGateway
{
    public function name(): string;

    public function isConfigured(): bool;

    public function createCharge(Payment $payment, User $student, string $language): GatewayChargeResult;

    public function getStatus(Payment $payment): GatewayStatusResult;

    public function cancelUnpaid(Payment $payment): bool;

    public function verifyNotification(array $payload): bool;
}
