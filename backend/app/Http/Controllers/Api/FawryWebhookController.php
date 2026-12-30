<?php

namespace App\Http\Controllers\Api;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentFulfilmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FawryWebhookController extends Controller
{
    public function __construct(
        private PaymentGateway $gateway,
        private PaymentFulfilmentService $fulfilment,
    ) {
    }

    public function __invoke(Request $request)
    {
        $payload = $request->all();
        $merchantRef = (string) ($payload['merchantRefNumber'] ?? '');
        if ($merchantRef === '') {
            Log::warning('Fawry webhook missing merchantRefNumber');

            return response('', 200);
        }

        $payment = Payment::query()->where('merchant_ref_num', $merchantRef)->first();
        if (! $payment) {
            Log::warning('Fawry webhook unknown merchant ref', ['merchant_ref_num' => $merchantRef]);

            return response('', 200);
        }

        if (! $this->gateway->verifyNotification($payload)) {
            Log::warning('Fawry webhook invalid signature', ['payment_id' => $payment->id]);

            return response('', 200);
        }

        $orderAmount = $payload['orderAmount'] ?? null;
        if ($orderAmount !== null && abs((float) $orderAmount - (float) $payment->amount) > 0.009) {
            Log::warning('Fawry webhook amount mismatch', ['payment_id' => $payment->id]);

            return response('', 200);
        }

        $orderStatus = strtoupper((string) ($payload['orderStatus'] ?? ''));
        if (in_array($orderStatus, ['NEW', 'UNPAID'], true)) {
            $payment->update([
                'gateway_order_status' => $orderStatus,
                'gateway_reference' => $payload['fawryRefNumber'] ?? $payment->gateway_reference,
            ]);

            return response('', 200);
        }

        if ($orderStatus !== 'PAID') {
            if (in_array($orderStatus, ['EXPIRED', 'CANCELED', 'CANCELLED', 'FAILED'], true) && $payment->status === 'pending') {
                $map = ['EXPIRED' => 'expired', 'FAILED' => 'failed'];
                $payment->markTerminal($map[$orderStatus] ?? 'canceled');
            }

            return response('', 200);
        }

        $result = $this->fulfilment->confirmAndFulfil($payment);
        if ($result === 'transient') {
            return response('', 503);
        }

        return response('', 200);
    }
}
