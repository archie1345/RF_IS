<?php

namespace App\Models;

use App\Models\Concerns\ResolvesUuidRouteBindings;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use HasUuids, ResolvesUuidRouteBindings {
        ResolvesUuidRouteBindings::resolveRouteBindingQuery insteadof HasUuids;
    }
    use SoftDeletes;

    protected $table = 'athlete_attendance';

    protected $primaryKey = 'athlete_attendance_id';

    protected $fillable = [
        'athlete_id',
        'training_session_id',
        'date',
        'status',
        'checked_in_at',
        'check_in_latitude',
        'check_in_longitude',
        'distance_meters',
        'location_warning',
        'location_status',
        'notes',
        'follow_up_owner',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'checked_in_at' => 'datetime',
            'check_in_latitude' => 'float',
            'check_in_longitude' => 'float',
            'distance_meters' => 'integer',
            'location_warning' => 'boolean',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class, 'athlete_id', 'athlete_id');
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id', 'training_session_id');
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
