<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\Contracts\QrisPaymentGateway;
use App\Services\PaymentVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentQrisChargeController extends Controller
{
    public function __construct(
        private readonly PaymentVisibilityService $paymentVisibility,
        private readonly QrisPaymentGateway $qrisGateway,
    ) {}

    public function __invoke(Request $request, Payment $payment): JsonResponse
    {
        abort_unless($this->paymentVisibility->userCanViewPayment($request, $payment), 403);

        try {
            $payload = $this->qrisGateway->resolveForPayment($payment);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }

        return response()->json([
            'qris' => $payload->toArray(),
        ]);
    }
}
