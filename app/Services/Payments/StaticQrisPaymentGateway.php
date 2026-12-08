<?php

namespace App\Services\Payments;

use App\Models\InvoiceTemplate;
use App\Models\Payment;
use App\Services\Payments\Contracts\QrisPaymentGateway;
use Illuminate\Support\Facades\Schema;

class StaticQrisPaymentGateway implements QrisPaymentGateway
{
    public const DEFAULT_LABEL = 'Pembayaran QRIS';

    public const DEFAULT_INSTRUCTIONS = 'Pindai QRIS, bayar sesuai sisa tagihan, lalu unggah bukti pembayaran untuk direview admin.';

    public function provider(): string
    {
        return 'static';
    }

    public function isConfigured(): bool
    {
        return filled($this->invoiceTemplate()?->qris_image_url);
    }

    public function defaultSettings(): QrisPaymentPayload
    {
        $template = $this->invoiceTemplate();
        $imageUrl = $template?->qris_image_url;

        return new QrisPaymentPayload(
            provider: $this->provider(),
            enabled: $template?->qris_enabled ?? true,
            configured: filled($imageUrl),
            label: $template?->qris_label ?: self::DEFAULT_LABEL,
            instructions: $template?->qris_instructions ?: self::DEFAULT_INSTRUCTIONS,
            imageUrl: $imageUrl,
            requiresManualProof: true,
        );
    }

    public function resolveForPayment(Payment $payment): QrisPaymentPayload
    {
        $base = $this->defaultSettings();

        return new QrisPaymentPayload(
            provider: $base->provider,
            enabled: $base->enabled,
            configured: $base->configured,
            label: $base->label,
            instructions: $base->instructions,
            imageUrl: $base->imageUrl,
            orderId: $payment->invoice_number,
            grossAmount: (float) ($payment->remaining_amount ?? $payment->total_amount ?? 0),
            requiresManualProof: true,
        );
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        return false;
    }

    private function invoiceTemplate(): ?InvoiceTemplate
    {
        if (! Schema::hasTable('invoice_templates')) {
            return null;
        }

        return InvoiceTemplate::query()->first();
    }
}
