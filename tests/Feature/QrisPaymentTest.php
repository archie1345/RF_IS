<?php

use App\Models\InvoiceTemplate;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Support\Domain\PaymentStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('shows an explicit QRIS placeholder when no official image is configured', function () {
    $athlete = User::factory()->create(['role' => 'athlete']);

    $this->actingAs($athlete)
        ->get(route('payments.qris'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('payments/QrisPaymentPage')
            ->where('qris.enabled', true)
            ->where('qris.configured', false)
            ->where('qris.imageUrl', null)
        );
});

it('allows an admin to upload and edit the static QRIS configuration', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $image = UploadedFile::fake()->image('official-qris.png', 800, 800);

    $this->actingAs($admin)
        ->post(route('admin.invoice-template.update'), [
            'qris_enabled' => true,
            'qris_label' => 'QRIS RF Taekwondo',
            'qris_instructions' => 'Bayar sesuai sisa tagihan lalu unggah bukti.',
            'qris_image' => $image,
        ])
        ->assertRedirect();

    $template = InvoiceTemplate::query()->where('name', 'default')->firstOrFail();

    expect($template->qris_enabled)->toBeTrue()
        ->and($template->qris_label)->toBe('QRIS RF Taekwondo')
        ->and($template->qris_image_path)->not->toBeNull()
        ->and($template->qris_image_url)->not->toBeNull();

    Storage::disk('public')->assertExists($template->qris_image_path);
    expect($template->toArray())->not->toHaveKey('qris_image_path');
});

it('replaces the old QRIS image without leaving an orphaned file', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $oldPath = UploadedFile::fake()->image('old.png')->store('payment-qris', 'public');
    $template = InvoiceTemplate::query()->create([
        'name' => 'default',
        'company_name' => 'RF IS',
        'qris_enabled' => true,
        'qris_label' => 'QRIS Lama',
        'qris_image_path' => $oldPath,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.invoice-template.update'), [
            'qris_enabled' => true,
            'qris_label' => 'QRIS Baru',
            'qris_instructions' => 'Gunakan QR terbaru.',
            'qris_image' => UploadedFile::fake()->image('new.png'),
        ])
        ->assertRedirect();

    $template->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($template->qris_image_path);
});

it('allows an admin to remove the official QRIS image and return to the placeholder', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $path = UploadedFile::fake()->image('qris.png')->store('payment-qris', 'public');
    $template = InvoiceTemplate::query()->create([
        'name' => 'default',
        'company_name' => 'RF IS',
        'qris_enabled' => true,
        'qris_label' => 'Pembayaran QRIS',
        'qris_image_path' => $path,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.invoice-template.update'), [
            'qris_enabled' => true,
            'qris_label' => 'Pembayaran QRIS',
            'remove_qris_image' => true,
        ])
        ->assertRedirect();

    expect($template->refresh()->qris_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('forbids non-admin users from editing QRIS settings', function () {
    $athlete = User::factory()->create(['role' => 'athlete']);

    $this->actingAs($athlete)
        ->post(route('admin.invoice-template.update'), [
            'qris_enabled' => false,
            'qris_label' => 'Unauthorized change',
        ])
        ->assertForbidden();
});

it('exposes configured QRIS details on the payments page for athletes', function () {
    Storage::fake('public');
    $athlete = User::factory()->create(['role' => 'athlete']);
    $path = UploadedFile::fake()->image('official-qris.png', 600, 600)->store('payment-qris', 'public');

    InvoiceTemplate::query()->create([
        'name' => 'default',
        'company_name' => 'RF IS',
        'qris_enabled' => true,
        'qris_label' => 'QRIS Resmi Klub',
        'qris_instructions' => 'Pindai dan unggah bukti.',
        'qris_image_path' => $path,
    ]);

    $this->actingAs($athlete)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('payments/PaymentsPage')
            ->where('qris.provider', 'static')
            ->where('qris.enabled', true)
            ->where('qris.label', 'QRIS Resmi Klub')
            ->where('qris.instructions', 'Pindai dan unggah bukti.')
            ->where('qris.configured', true)
            ->where('qris.requiresManualProof', true)
            ->where('qris.imageUrl', Storage::disk('public')->url($path))
        );
});

it('resolves static QRIS for a visible invoice and denies unrelated users', function () {
    Storage::fake('public');
    $athlete = User::factory()->create(['role' => 'athlete']);
    $otherAthlete = User::factory()->create(['role' => 'athlete']);
    $path = UploadedFile::fake()->image('official-qris.png', 600, 600)->store('payment-qris', 'public');

    InvoiceTemplate::query()->create([
        'name' => 'default',
        'company_name' => 'RF IS',
        'qris_enabled' => true,
        'qris_label' => 'QRIS Klub',
        'qris_image_path' => $path,
    ]);

    $payment = Payment::query()->create([
        'invoice_number' => 'INV-QRIS-001',
        'bill_kind' => 'INVOICE',
        'billable_user_id' => $athlete->id,
        'payer_user_id' => $athlete->id,
        'payment_type' => 'TUITION',
        'amount' => 150000,
        'total_amount' => 150000,
        'paid_amount' => 0,
        'remaining_amount' => 150000,
        'status' => PaymentStatus::PENDING,
        'payment_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
    ]);

    $this->actingAs($athlete)
        ->getJson(route('payments.qris.show', $payment))
        ->assertOk()
        ->assertJsonPath('qris.provider', 'static')
        ->assertJsonPath('qris.orderId', 'INV-QRIS-001')
        ->assertJsonPath('qris.requiresManualProof', true)
        ->assertJsonPath('qris.imageUrl', Storage::disk('public')->url($path));

    $this->actingAs($otherAthlete)
        ->getJson(route('payments.qris.show', $payment))
        ->assertForbidden();
});

it('creates a dynamic Midtrans QRIS charge when the midtrans driver is enabled', function () {
    config()->set('services.qris.driver', 'midtrans');
    config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
    config()->set('services.midtrans.is_production', false);

    Http::fake([
        'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
            'status_code' => '201',
            'transaction_id' => 'midtrans-tx-123',
            'order_id' => 'INV-MID-001-20261208174000',
            'gross_amount' => '200000.00',
            'expiry_time' => '2026-12-08 18:10:00',
            'qr_string' => '00020101021226620014ID.CO.MIDTRANS',
            'actions' => [
                [
                    'name' => 'generate-qr-code',
                    'method' => 'GET',
                    'url' => 'https://api.sandbox.midtrans.com/v2/qris/midtrans-tx-123/qr-code',
                ],
            ],
        ], 201),
    ]);

    $athlete = User::factory()->create(['role' => 'athlete']);
    $payment = Payment::query()->create([
        'invoice_number' => 'INV-MID-001',
        'bill_kind' => 'INVOICE',
        'billable_user_id' => $athlete->id,
        'payer_user_id' => $athlete->id,
        'payment_type' => 'TUITION',
        'amount' => 200000,
        'total_amount' => 200000,
        'paid_amount' => 0,
        'remaining_amount' => 200000,
        'status' => PaymentStatus::PENDING,
        'payment_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
    ]);

    $this->actingAs($athlete)
        ->getJson(route('payments.qris.show', $payment))
        ->assertOk()
        ->assertJsonPath('qris.provider', 'midtrans')
        ->assertJsonPath('qris.requiresManualProof', false)
        ->assertJsonPath('qris.transactionId', 'midtrans-tx-123')
        ->assertJsonPath('qris.imageUrl', 'https://api.sandbox.midtrans.com/v2/qris/midtrans-tx-123/qr-code');
});

it('verifies Midtrans webhook signatures and idempotently settles invoices', function () {
    $serverKey = 'SB-Mid-server-webhook-secret';
    config()->set('services.midtrans.server_key', $serverKey);

    $athlete = User::factory()->create(['role' => 'athlete']);
    $payment = Payment::query()->create([
        'invoice_number' => 'INV-HOOK-001',
        'bill_kind' => 'INVOICE',
        'billable_user_id' => $athlete->id,
        'payer_user_id' => $athlete->id,
        'payment_type' => 'TUITION',
        'amount' => 175000,
        'total_amount' => 175000,
        'paid_amount' => 0,
        'remaining_amount' => 175000,
        'status' => PaymentStatus::PENDING,
        'payment_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
    ]);

    $orderId = 'INV-HOOK-001-20261208174000';
    $statusCode = '200';
    $grossAmount = '175000.00';
    $signature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

    $payload = [
        'order_id' => $orderId,
        'transaction_id' => 'midtrans-settle-999',
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'transaction_status' => 'settlement',
        'signature_key' => $signature,
    ];

    $this->postJson(route('api.webhooks.midtrans'), [...$payload, 'signature_key' => 'invalid'])
        ->assertForbidden();

    $this->postJson(route('api.webhooks.midtrans'), $payload)
        ->assertOk()
        ->assertJsonPath('status', 'ok');

    // Replay must be idempotent and not duplicate ledger transactions.
    $this->postJson(route('api.webhooks.midtrans'), $payload)
        ->assertOk();

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::COMPLETED)
        ->and((float) $payment->paid_amount)->toBe(175000.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0)
        ->and(PaymentTransaction::query()->where('payment_id', $payment->payment_id)->count())->toBe(1);
});
