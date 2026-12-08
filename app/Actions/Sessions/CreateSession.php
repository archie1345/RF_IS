<?php

namespace App\Actions\Sessions;

use App\Actions\Attendance\InitializeSessionAttendance;
use App\Models\Athlete;
use App\Models\Group;
use App\Models\TrainingHoliday;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\SessionVisibilityService;
use App\Support\Domain\SessionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateSession
{
    public function __construct(
        private readonly SessionVisibilityService $sessionVisibility,
        private readonly InitializeSessionAttendance $initializeAttendance,
    ) {}

    public function handle(User $user, array $validated): array
    {
        if (TrainingHoliday::blocksDateAndBranch(
            (string) $validated['session_date'],
            (int) $validated['branch_id'],
        )) {
            throw ValidationException::withMessages([
                'session_date' => 'Sessions cannot be scheduled on a holiday for the selected branch.',
            ]);
        }

        $requestedCoachIds = collect($validated['coach_ids'] ?? [])
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->values();

        $group = ! empty($validated['group_id'])
            ? Group::query()->find($validated['group_id'])
            : null;

        if ($user->isAdmin()) {
            $primaryCoachId = filled($validated['coach_id'] ?? null)
                ? (string) $validated['coach_id']
                : ($requestedCoachIds->first()
                    ?? ($group?->coach_id ? (string) $group->coach_id : null)
                    ?? $this->sessionVisibility->coachProfileIdFor($user));
        } else {
            $primaryCoachId = $this->sessionVisibility->coachProfileIdFor($user);
        }

        if (empty($primaryCoachId)) {
            throw ValidationException::withMessages(['coach_id' => 'Coach is required for attendance session.']);
        }

        if (! $user->isAdmin() && $group) {
            $groupIsAssigned = Group::query()
                ->assignedToCoach($primaryCoachId)
                ->where('group_id', $group->group_id)
                ->exists();

            abort_unless($groupIsAssigned, 403);
        }

        $sessionType = SessionType::normalize($validated['session_type'] ?? ($group?->class_type ?: SessionType::REGULER));
        $dedicatedAthleteId = SessionType::isPrivate($sessionType) && $group === null
            ? ($validated['dedicated_athlete_id'] ?? null)
            : null;

        if (SessionType::isPrivate($sessionType) && $group === null && empty($dedicatedAthleteId)) {
            throw ValidationException::withMessages([
                'dedicated_athlete_id' => 'Select a dedicated athlete or private class for a private session.',
            ]);
        }

        if (! $user->isAdmin() && $dedicatedAthleteId !== null) {
            $athleteAllowed = Athlete::query()
                ->where('athlete_id', $dedicatedAthleteId)
                ->where(function (Builder $query) use ($primaryCoachId): void {
                    $query->whereHas('group', fn (Builder $g) => $g->assignedToCoach($primaryCoachId))
                        ->orWhereHas('privateGroups', fn (Builder $g) => $g->assignedToCoach($primaryCoachId));
                })
                ->exists();

            abort_unless($athleteAllowed, 403);
        }

        $coachIds = collect([$primaryCoachId])
            ->merge($requestedCoachIds)
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        unset($validated['coach_ids']);
        $validated['coach_id'] = $primaryCoachId;
        $validated['session_type'] = $sessionType;
        $validated['dedicated_athlete_id'] = $dedicatedAthleteId;

        return DB::transaction(function () use ($validated, $coachIds): array {
            $session = TrainingSession::query()->create($validated);

            if ($this->sessionVisibility->hasCoachPivotTable()) {
                $session->assignedCoaches()->sync($coachIds);
            }

            $initializedCount = $this->initializeAttendance->shouldPreInitialize($session)
                ? $this->initializeAttendance->handle($session)
                : 0;

            return [$session, $initializedCount];
        });
    }
}
