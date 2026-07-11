<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use App\Services\Payment\PaymentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * DigiCash callback endpoint. The payload is a trigger only — never an oracle:
 * its amount/status are not trusted. We take just the referenceId, find our
 * PaymentRequest, and let the service re-verify the real status with the
 * gateway before anything settles. The endpoint always answers 200 so the
 * gateway does not retry a payload we have already acknowledged.
 */
class DigiCashWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentRequestService $payments): JsonResponse
    {
        $reference = (string) (
            data_get($request->all(), 'data.referenceId')
            ?? data_get($request->all(), 'referenceId', '')
        );

        if ($reference !== '') {
            $paymentRequest = PaymentRequest::where('reference', $reference)->first();

            if ($paymentRequest && ! $paymentRequest->isTerminal() && $payments->enabled()) {
                try {
                    $payments->verifyAndSettle($paymentRequest);
                } catch (\Throwable $e) {
                    // Swallow: a failed verify must not make us 500, or the
                    // gateway retries forever. A later trigger / poll recovers.
                    Log::error('DigiCash webhook settlement failed', [
                        'reference' => $reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json(['received' => true]);
    }
}
