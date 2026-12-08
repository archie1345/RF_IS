<?php

namespace App\Services\Payments\Contracts;

use App\Models\Payment;
use App\Services\Payments\QrisPaymentPayload;

interface QrisPaymentGateway
{
    public function provider(): string;

    public function isConfigured(): bool;

    public function defaultSettings(): QrisPaymentPayload;

    public function resolveForPayment(Payment $payment): QrisPaymentPayload;

    /** @param array<string, mixed> $payload */
    public function verifyWebhookSignature(array $payload): bool;
}
