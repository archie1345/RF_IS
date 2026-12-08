<?php

namespace App\Services\Payments;

readonly class QrisPaymentPayload
{
    public function __construct(
        public string $provider,
        public bool $enabled,
        public bool $configured,
        public string $label,
        public string $instructions,
        public ?string $imageUrl = null,
        public ?string $qrString = null,
        public ?string $orderId = null,
        public ?string $transactionId = null,
        public ?float $grossAmount = null,
        public ?string $expiresAt = null,
        public bool $requiresManualProof = true,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'enabled' => $this->enabled,
            'configured' => $this->configured,
            'label' => $this->label,
            'instructions' => $this->instructions,
            'imageUrl' => $this->imageUrl,
            'qrString' => $this->qrString,
            'orderId' => $this->orderId,
            'transactionId' => $this->transactionId,
            'grossAmount' => $this->grossAmount,
            'expiresAt' => $this->expiresAt,
            'requiresManualProof' => $this->requiresManualProof,
        ];
    }
}
