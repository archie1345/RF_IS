<?php

namespace App\Actions\Payments;

use App\Models\EventRegistration;
use App\Models\Payment;
use App\Support\Domain\PaymentStatus;

class SyncChampionshipRegistrationStatus
{
    public function handle(Payment $payment): void
    {
        if (
            $payment->payment_type !== 'CHAMPIONSHIP'
            || blank($payment->reference_id)
        ) {
            return;
        }

        $isSettled = (float) ($payment->remaining_amount ?? 0) <= 0
            || $payment->status === PaymentStatus::COMPLETED;

        if (! $isSettled) {
            return;
        }

        EventRegistration::query()
            ->where('evrid', $payment->reference_id)
            ->where('status', 'PENDING')
            ->update(['status' => 'CONFIRMED']);
    }
}
