<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Services\Payments\Contracts\QrisPaymentGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransQrisPaymentGateway implements QrisPaymentGateway
{
    public const DEFAULT_LABEL = 'Pembayaran QRIS (Midtrans)';

    public const DEFAULT_INSTRUCTIONS = 'Pindai kode QRIS Midtrans di bawah. Pembayaran akan terverifikasi otomatis setelah transaksi berhasil.';

    public function provider(): string
    {
        return 'midtrans';
    }

    public function isConfigured(): bool
    {
        return filled($this->serverKey());
    }

    public function defaultSettings(): QrisPaymentPayload
    {
        return new QrisPaymentPayload(
            provider: $this->provider(),
            enabled: $this->isConfigured(),
            configured: $this->isConfigured(),
            label: self::DEFAULT_LABEL,
            instructions: self::DEFAULT_INSTRUCTIONS,
            requiresManualProof: false,
        );
    }

    public function resolveForPayment(Payment $payment): QrisPaymentPayload
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        $grossAmount = (int) round(max((float) ($payment->remaining_amount ?? $payment->total_amount ?? 0), 0));
        if ($grossAmount <= 0) {
            return new QrisPaymentPayload(
                provider: $this->provider(),
                enabled: true,
                configured: true,
                label: self::DEFAULT_LABEL,
                instructions: 'Tagihan ini sudah lunas.',
                orderId: $payment->invoice_number,
                grossAmount: 0.0,
                requiresManualProof: false,
            );
        }

        $orderId = $this->buildOrderId($payment);
        $expiryMinutes = max((int) config('services.midtrans.qris_expiry_minutes', 30), 5);

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->apiBaseUrl().'/v2/charge', [
                'payment_type' => 'qris',
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ],
                'qris' => [
                    'acquirer' => 'gopay',
                ],
                'custom_expiry' => [
                    'expiry_duration' => $expiryMinutes,
                    'unit' => 'minute',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Failed to create Midtrans QRIS charge: '.$response->status());
        }

        $body = $response->json();
        $actions = is_array($body['actions'] ?? null) ? $body['actions'] : [];
        $qrImageUrl = null;

        foreach ($actions as $action) {
            if (($action['name'] ?? null) === 'generate-qr-code' && filled($action['url'] ?? null)) {
                $qrImageUrl = (string) $action['url'];
                break;
            }
        }

        return new QrisPaymentPayload(
            provider: $this->provider(),
            enabled: true,
            configured: filled($qrImageUrl) || filled($body['qr_string'] ?? null),
            label: self::DEFAULT_LABEL,
            instructions: self::DEFAULT_INSTRUCTIONS,
            imageUrl: $qrImageUrl,
            qrString: isset($body['qr_string']) ? (string) $body['qr_string'] : null,
            orderId: isset($body['order_id']) ? (string) $body['order_id'] : $orderId,
            transactionId: isset($body['transaction_id']) ? (string) $body['transaction_id'] : null,
            grossAmount: (float) $grossAmount,
            expiresAt: isset($body['expiry_time']) ? (string) $body['expiry_time'] : null,
            requiresManualProof: false,
        );
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        $serverKey = $this->serverKey();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    private function buildOrderId(Payment $payment): string
    {
        $invoice = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $payment->invoice_number) ?: 'INV';

        return substr($invoice.'-'.now()->format('YmdHis'), 0, 50);
    }

    private function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    private function apiBaseUrl(): string
    {
        $configured = trim((string) config('services.midtrans.api_base_url', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        return config('services.midtrans.is_production', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}
