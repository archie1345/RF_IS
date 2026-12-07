<?php

namespace App\Models;

use App\Models\Concerns\ResolvesUuidRouteBindings;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class TrainingSession extends Model
{
    use HasUuids, ResolvesUuidRouteBindings {
        ResolvesUuidRouteBindings::resolveRouteBindingQuery insteadof HasUuids;
    }
    use SoftDeletes;

    protected $table = 'training_sessions';

    protected $primaryKey = 'training_session_id';

    protected $fillable = [
        'weekly_training_schedule_id',
        'coach_id',
        'branch_id',
        'group_id',
        'session_type',
        'dedicated_athlete_id',
        'title',
        'location',
        'session_date',
        'start_time',
        'end_time',
        'status',
        'is_manually_overridden',
        'metadata',
        'attendance_token_hash',
        'attendance_qr_token',
        'attendance_opens_at',
        'attendance_closes_at',
        'attendance_qr_generated_at',
        'attendance_qr_revoked_at',
    ];

    protected $hidden = [
        'attendance_token_hash',
        'attendance_qr_token',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_manually_overridden' => 'boolean',
            'attendance_qr_token' => 'encrypted',
            'attendance_opens_at' => 'datetime',
            'attendance_closes_at' => 'datetime',
            'attendance_qr_generated_at' => 'datetime',
            'attendance_qr_revoked_at' => 'datetime',
        ];
    }

    protected function sessionDate(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?Carbon => filled($value) ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value): ?string => filled($value) ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public function weeklyTrainingSchedule(): BelongsTo
    {
        return $this->belongsTo(WeeklyTrainingSchedule::class, 'weekly_training_schedule_id', 'weekly_training_schedule_id');
    }

    public function primaryCoach(): BelongsTo
    {
        return $this->belongsTo(Coach::class, 'coach_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'group_id');
    }

    public function dedicatedAthlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class, 'dedicated_athlete_id', 'athlete_id');
    }

    public function assignedCoaches(): BelongsToMany
    {
        return $this->belongsToMany(Coach::class, 'training_session_coaches', 'training_session_id', 'coach_id')
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'training_session_id', 'training_session_id');
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
