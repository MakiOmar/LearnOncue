<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\User;
use App\Support\Payment\GatewayChargeResult;
use App\Support\Payment\GatewayStatusResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FawryPayAtFawryGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fawry';
    }

    public function isConfigured(): bool
    {
        return filled(config('fawry.merchant_code')) && filled(config('fawry.security_key'));
    }

    public function host(): string
    {
        return config('fawry.staging')
            ? (string) config('fawry.staging_host')
            : (string) config('fawry.production_host');
    }

    public function formatAmount(mixed $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        return number_format((float) $amount, 2, '.', '');
    }

    public function chargeSignature(string $merchantRefNum, string $customerProfileId, string $amount): string
    {
        return hash(
            'sha256',
            (string) config('fawry.merchant_code')
            . $merchantRefNum
            . $customerProfileId
            . 'PayAtFawry'
            . $this->formatAmount($amount)
            . (string) config('fawry.security_key')
        );
    }

    public function statusSignature(string $merchantRefNum): string
    {
        return hash(
            'sha256',
            (string) config('fawry.merchant_code').$merchantRefNum.(string) config('fawry.security_key')
        );
    }

    public function cancelSignature(string $orderRefNo, string $lang = 'en-gb'): string
    {
        return hash(
            'sha256',
            $orderRefNo.(string) config('fawry.merchant_code').$lang.(string) config('fawry.security_key')
        );
    }

    public function createCharge(Payment $payment, User $student, string $language): GatewayChargeResult
    {
        $amount = $this->formatAmount($payment->amount);
        $profileId = (string) $student->id;
        $payload = [
            'merchantCode' => config('fawry.merchant_code'),
            'merchantRefNum' => $payment->merchant_ref_num,
            'customerName' => $student->name,
            'customerMobile' => $student->phone,
            'customerEmail' => $student->email,
            'customerProfileId' => $profileId,
            'amount' => $amount,
            'paymentExpiry' => ($payment->expires_at ?? now()->addHours((int) config('fawry.code_ttl_hours', 48)))->getTimestamp() * 1000,
            'currencyCode' => 'EGP',
            'language' => $language,
            'chargeItems' => [[
                'itemId' => 'course-'.$payment->course_id,
                'description' => 'Course access '.$payment->academic_year,
                'price' => $amount,
                'quantity' => '1',
            ]],
            'signature' => $this->chargeSignature($payment->merchant_ref_num, $profileId, $amount),
            'paymentMethod' => 'PayAtFawry',
            'description' => 'Course payment '.$payment->academic_year,
        ];

        if (filled(config('fawry.callback_url'))) {
            $payload['orderWebHookUrl'] = config('fawry.callback_url');
        }

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->post($this->host().'/ECommerceWeb/Fawry/payments/charge', $payload);
        } catch (ConnectionException $e) {
            Log::warning('Fawry charge timeout', ['merchant_ref_num' => $payment->merchant_ref_num]);

            return new GatewayChargeResult(ok: false, timeout: true, errorMessage: 'Fawry charge timed out');
        }

        $data = $response->json() ?? [];
        $statusCode = (int) ($data['statusCode'] ?? $response->status());
        $reference = isset($data['referenceNumber']) ? (string) $data['referenceNumber'] : null;

        if ($statusCode === 200 && filled($reference)) {
            return new GatewayChargeResult(
                ok: true,
                referenceNumber: $reference,
                orderStatus: $data['orderStatus'] ?? 'NEW',
                fees: isset($data['fawryFees']) ? (float) $data['fawryFees'] : null,
                raw: $this->safeMeta($data),
            );
        }

        return new GatewayChargeResult(
            ok: false,
            errorCode: (string) $statusCode,
            errorMessage: (string) ($data['statusDescription'] ?? 'Fawry charge failed'),
            raw: $this->safeMeta($data),
        );
    }

    public function getStatus(Payment $payment): GatewayStatusResult
    {
        try {
            $response = Http::timeout(15)->get($this->host().'/ECommerceWeb/Fawry/payments/status/v2', [
                'merchantCode' => config('fawry.merchant_code'),
                'merchantRefNumber' => $payment->merchant_ref_num,
                'signature' => $this->statusSignature($payment->merchant_ref_num),
            ]);
        } catch (ConnectionException $e) {
            return new GatewayStatusResult(ok: false, transient: true, errorCode: 'timeout');
        }

        if ($response->serverError()) {
            return new GatewayStatusResult(ok: false, transient: true, errorCode: (string) $response->status());
        }

        $data = $response->json() ?? [];
        $orderStatus = $data['orderStatus'] ?? null;
        $statusCode = (string) ($data['statusCode'] ?? '');

        if ($statusCode === '9938' || (! $orderStatus && $response->clientError())) {
            return new GatewayStatusResult(ok: false, errorCode: $statusCode ?: '9938', raw: $this->safeMeta($data));
        }

        if (! $orderStatus) {
            return new GatewayStatusResult(ok: false, transient: true, errorCode: $statusCode ?: 'unknown', raw: $this->safeMeta($data));
        }

        return new GatewayStatusResult(
            ok: true,
            orderStatus: (string) $orderStatus,
            orderAmount: isset($data['orderAmount']) ? (float) $data['orderAmount'] : null,
            paymentAmount: isset($data['paymentAmount']) ? (float) $data['paymentAmount'] : null,
            fees: isset($data['fawryFees']) ? (float) $data['fawryFees'] : null,
            referenceNumber: isset($data['fawryRefNumber']) ? (string) $data['fawryRefNumber'] : (isset($data['referenceNumber']) ? (string) $data['referenceNumber'] : null),
            paymentReference: (string) ($data['paymentRefrenceNumber'] ?? $data['paymentReferenceNumber'] ?? ''),
            raw: $this->safeMeta($data),
        );
    }

    public function cancelUnpaid(Payment $payment): bool
    {
        if (! filled($payment->gateway_reference)) {
            return true;
        }

        $lang = 'en-gb';
        try {
            $response = Http::timeout(15)->post($this->host().'/ECommerceWeb/api/orders/cancel-unpaid-order', [
                'merchantAccount' => config('fawry.merchant_code'),
                'orderRefNo' => $payment->gateway_reference,
                'lang' => $lang,
                'signature' => $this->cancelSignature($payment->gateway_reference, $lang),
            ]);
        } catch (ConnectionException $e) {
            return false;
        }

        return $response->successful();
    }

    public function verifyNotification(array $payload): bool
    {
        $refNumber = (string) ($payload['fawryRefNumber'] ?? $payload['referenceNumber'] ?? '');
        $paymentRef = (string) ($payload['paymentRefrenceNumber'] ?? $payload['paymentReferenceNumber'] ?? '');

        $signatureString = $refNumber
            .($payload['merchantRefNumber'] ?? '')
            .$this->formatAmount($payload['paymentAmount'] ?? null)
            .$this->formatAmount($payload['orderAmount'] ?? null)
            .($payload['orderStatus'] ?? '')
            .($payload['paymentMethod'] ?? '')
            .$paymentRef
            .(string) config('fawry.security_key');

        $expected = hash('sha256', $signatureString);
        $given = (string) ($payload['messageSignature'] ?? $payload['signature'] ?? '');

        return $given !== '' && hash_equals($expected, $given);
    }

    private function safeMeta(array $data): array
    {
        unset($data['signature'], $data['messageSignature']);

        return $data;
    }
}
