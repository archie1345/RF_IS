<?php

namespace App\Console\Commands;

use App\Models\BillingSetting;
use App\Services\BillingInvoiceGenerator;
use App\Support\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class GenerateMonthlyTuitionBills extends Command
{
    protected $signature = 'tuition:generate-monthly {--month=} {--amount=} {--force}';

    protected $description = 'Generate monthly tuition invoices using the most specific active billing rule.';

    public function __construct(private readonly BillingInvoiceGenerator $generator)
    {
        parent::__construct();
    }

    /**
     * @return array{should_run: bool, reason: string}
     */
    public static function shouldRunScheduledGeneration(
        bool $isActive,
        int $invoiceDay,
        string $invoiceTime,
        ?string $lastGeneratedPeriod,
        CarbonInterface $now,
    ): array {
        if (! $isActive) {
            return [
                'should_run' => false,
                'reason' => 'Monthly tuition generation is disabled.',
            ];
        }

        $effectiveDay = min(max($invoiceDay, 1), $now->daysInMonth);
        $scheduledTime = substr($invoiceTime, 0, 5);
        $scheduledAt = $now->copy()->day($effectiveDay)->setTimeFromTimeString($scheduledTime.':00');

        if ($now->lt($scheduledAt)) {
            return [
                'should_run' => false,
                'reason' => "Monthly tuition generation is scheduled for day {$invoiceDay} at {$scheduledTime}.",
            ];
        }

        $currentPeriod = $now->format('Y-m');
        $isExactMinute = $now->format('Y-m-d H:i') === $scheduledAt->format('Y-m-d H:i');

        if (! $isExactMinute && $lastGeneratedPeriod === $currentPeriod) {
            return [
                'should_run' => false,
                'reason' => "Monthly tuition generation for {$currentPeriod} has already completed.",
            ];
        }

        return [
            'should_run' => true,
            'reason' => 'due',
        ];
    }

    public function handle(): int
    {
        $setting = BillingSetting::query()->where('name', 'monthly_tuition')->first();
        $now = now(config('app.timezone', 'Asia/Jakarta'));

        if (! $this->option('force')) {
            $decision = self::shouldRunScheduledGeneration(
                isActive: (bool) ($setting?->is_active ?? true),
                invoiceDay: (int) ($setting?->invoice_day ?? 1),
                invoiceTime: (string) ($setting?->invoice_time ?? '01:10:00'),
                lastGeneratedPeriod: $setting?->last_generated_period,
                now: $now,
            );

            if (! $decision['should_run']) {
                $this->info($decision['reason']);

                return self::SUCCESS;
            }
        }

        try {
            $month = $this->option('month')
                ? Carbon::createFromFormat('Y-m', (string) $this->option('month'))->startOfMonth()
                : $now->copy()->startOfMonth();
            $override = $this->option('amount') !== null ? (float) $this->option('amount') : null;
            $result = $this->generator->generateMonthly($month, $override);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($setting && $override === null && Schema::hasColumn('billing_settings', 'last_generated_period')) {
            $setting->forceFill([
                'last_generated_period' => $month->format('Y-m'),
                'last_generated_at' => $now,
            ])->save();
        }

        if (($result['created'] ?? 0) > 0 || $this->option('force')) {
            ActivityLogger::log(
                null,
                'billing.monthly.cron_generated',
                'finance',
                'Generated monthly tuition bills via command',
                $setting,
                [
                    'month' => $month->format('Y-m'),
                    'created' => $result['created'],
                    'skipped' => $result['skipped'],
                    'forced' => (bool) $this->option('force'),
                ],
            );
        }

        $this->info("Generated {$result['created']} monthly tuition bills. Skipped {$result['skipped']} existing bills.");

        return self::SUCCESS;
    }
}
