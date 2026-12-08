<?php

namespace App\Models;

use App\Models\Concerns\ResolvesUuidRouteBindings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class TrainingHoliday extends Model
{
    use HasUuids, ResolvesUuidRouteBindings {
        ResolvesUuidRouteBindings::resolveRouteBindingQuery insteadof HasUuids;
    }

    protected $table = 'training_holidays';

    protected $fillable = [
        'branch_id',
        'holiday_date',
        'name',
        'notes',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public static function blocksDateAndBranch(string $isoDate, ?int $branchId): bool
    {
        return self::query()
            ->where('is_active', true)
            ->whereDate('holiday_date', $isoDate)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->exists();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Determine whether any active holiday in the collection blocks the given ISO date and branch.
     *
     * @param  iterable<int, self|object>  $holidays
     */
    public static function matchesDateAndBranch(iterable $holidays, string $isoDate, ?int $branchId): bool
    {
        foreach ($holidays as $holiday) {
            if (! ($holiday->is_active ?? true)) {
                continue;
            }

            $rawDate = $holiday->holiday_date ?? null;
            $holidayIso = $rawDate instanceof CarbonInterface
                ? $rawDate->toDateString()
                : ($rawDate ? Carbon::parse((string) $rawDate)->toDateString() : null);

            if ($holidayIso !== $isoDate) {
                continue;
            }

            $holidayBranchId = $holiday->branch_id ?? null;
            if ($holidayBranchId === null || ($branchId !== null && (int) $holidayBranchId === $branchId)) {
                return true;
            }
        }

        return false;
    }
}
