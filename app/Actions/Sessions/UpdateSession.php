<?php

namespace App\Actions\Sessions;

use App\Actions\Attendance\InitializeSessionAttendance;
use App\Models\Attendance;
use App\Models\CoachAttendance;
use App\Models\TrainingHoliday;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\SessionVisibilityService;
use App\Support\Domain\AttendanceStatus;
use App\Support\Domain\SessionStatus;
use App\Support\Domain\SessionType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UpdateSession
{
    public function __construct(
        private readonly SessionVisibilityService $sessionVisibility,
        private readonly InitializeSessionAttendance $initializeAttendance,
    ) {}

    public static function hasRealRowActivity(string $status, mixed $checkedInAt, ?string $notes): bool
    {
        return $status !== AttendanceStatus::ABSENT
            || $checkedInAt !== null
            || trim((string) $notes) !== '';
    }

    public function handle(User $user, TrainingSession $session, array $validated): TrainingSession
    {
        return DB::transaction(function () use ($user, $session, $validated): TrainingSession {
            $lockedSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($session->training_session_id);

            abort_unless(
                $user->isAdmin() || $this->sessionVisibility->coachCanAccessSession($user, $lockedSession),
                403,
            );

            if (TrainingHoliday::blocksDateAndBranch(
                Carbon::parse((string) ($validated['session_date'] ?? $lockedSession->session_date))->toDateString(),
                (int) ($validated['branch_id'] ?? $lockedSession->branch_id),
            )) {
                throw ValidationException::withMessages([
                    'session_date' => 'Sessions cannot be scheduled on a holiday for the selected branch.',
                ]);
            }

            $this->assertHistoricalIdentityIsUnchanged($lockedSession, $validated);

            $requestedCoachIds = array_key_exists('coach_ids', $validated)
                ? collect($validated['coach_ids'] ?? [])->filter()->map(fn ($id): string => (string) $id)->values()
                : null;
            unset($validated['coach_ids']);

            if ($user->isAdmin()) {
                $primaryCoachId = filled($validated['coach_id'] ?? null)
                    ? (string) $validated['coach_id']
                    : ($requestedCoachIds?->first() ?? $lockedSession->coach_id ?? $this->sessionVisibility->coachProfileIdFor($user));
            } else {
                $primaryCoachId = $lockedSession->coach_id
                    ?: $this->sessionVisibility->coachProfileIdFor($user);
            }

            if (blank($primaryCoachId)) {
                throw ValidationException::withMessages([
                    'coach_id' => 'Coach is required for attendance session.',
                ]);
            }

            $validated['coach_id'] = $primaryCoachId;

            if (array_key_exists('session_type', $validated) && filled($validated['session_type'])) {
                $validated['session_type'] = SessionType::normalize($validated['session_type']);
                if (! SessionType::isPrivate($validated['session_type']) || ! empty($validated['group_id'])) {
                    $validated['dedicated_athlete_id'] = null;
                }
            }

            if (
                $lockedSession->weekly_training_schedule_id !== null
                && Schema::hasColumn('training_sessions', 'is_manually_overridden')
                && $this->scheduleManagedFieldChanged($lockedSession, $validated)
            ) {
                $validated['is_manually_overridden'] = true;
            }

            $previousDate = optional($lockedSession->session_date)->toDateString();
            $lockedSession->update($validated);
            $nextDate = optional($lockedSession->session_date)->toDateString();

            if ($this->sessionVisibility->hasCoachPivotTable()) {
                if ($user->isAdmin() && $requestedCoachIds !== null) {
                    $syncIds = collect([$primaryCoachId])->merge($requestedCoachIds)->unique()->values()->all();
                    $lockedSession->assignedCoaches()->sync($syncIds);
                } else {
                    $lockedSession->assignedCoaches()->syncWithoutDetaching([$primaryCoachId]);
                }
            }

            if (in_array((string) $lockedSession->status, [SessionStatus::CANCELED, SessionStatus::DRAFT], true)) {
                $this->initializeAttendance->purgeUnrecordedAbsentRows($lockedSession);
            } elseif ($previousDate !== $nextDate && $nextDate !== null) {
                Attendance::query()
                    ->where('training_session_id', $lockedSession->training_session_id)
                    ->where('status', AttendanceStatus::ABSENT)
                    ->whereNull('checked_in_at')
                    ->update(['date' => $nextDate]);
            }

            return $lockedSession->refresh();
        });
    }

    private function scheduleManagedFieldChanged(TrainingSession $session, array $validated): bool
    {
        return (string) $session->title !== (string) ($validated['title'] ?? $session->title)
            || (string) $session->branch_id !== (string) ($validated['branch_id'] ?? $session->branch_id)
            || (string) ($session->group_id ?? '') !== (string) ($validated['group_id'] ?? '')
            || (string) ($session->location ?? '') !== (string) ($validated['location'] ?? '')
            || optional($session->session_date)->toDateString() !== Carbon::parse($validated['session_date'] ?? $session->session_date)->toDateString()
            || $this->clockValue($session->start_time) !== $this->clockValue($validated['start_time'] ?? $session->start_time)
            || $this->clockValue($session->end_time) !== $this->clockValue($validated['end_time'] ?? $session->end_time)
            || (string) $session->status !== (string) ($validated['status'] ?? $session->status)
            || (string) $session->coach_id !== (string) ($validated['coach_id'] ?? $session->coach_id);
    }

    private function assertHistoricalIdentityIsUnchanged(TrainingSession $session, array $validated): void
    {
        $hasRealAthleteHistory = $session->attendances()
            ->where(function ($query): void {
                $query->where('status', '!=', AttendanceStatus::ABSENT)
                    ->orWhereNotNull('checked_in_at')
                    ->orWhere(function ($notesQuery): void {
                        $notesQuery->whereNotNull('notes')
                            ->whereRaw("TRIM(notes) != ''");
                    });
            })
            ->exists();

        $hasRealCoachHistory = Schema::hasTable('coach_attendance')
            && CoachAttendance::query()
                ->where('training_session_id', $session->training_session_id)
                ->where(function ($query): void {
                    $query->where('status', 'TEACH')
                        ->orWhereNotNull('checked_at');
                })
                ->exists();

        if (! $hasRealAthleteHistory && ! $hasRealCoachHistory) {
            return;
        }

        $comparisons = [
            'branch_id' => [
                (string) $session->branch_id,
                (string) ($validated['branch_id'] ?? $session->branch_id),
            ],
            'group_id' => [
                (string) ($session->group_id ?? ''),
                (string) ($validated['group_id'] ?? ''),
            ],
            'session_date' => [
                optional($session->session_date)->toDateString(),
                Carbon::parse($validated['session_date'] ?? $session->session_date)->toDateString(),
            ],
            'start_time' => [
                $this->clockValue($session->start_time),
                $this->clockValue($validated['start_time'] ?? $session->start_time),
            ],
            'end_time' => [
                $this->clockValue($session->end_time),
                $this->clockValue($validated['end_time'] ?? $session->end_time),
            ],
        ];

        $changedFields = collect($comparisons)
            ->filter(fn (array $values): bool => $values[0] !== $values[1])
            ->keys()
            ->values();

        if ($changedFields->isNotEmpty()) {
            throw ValidationException::withMessages([
                'session' => 'Branch, class, date, and time cannot be changed after attendance history exists. Create a new session instead.',
                ...$changedFields->mapWithKeys(fn (string $field): array => [
                    $field => 'This field is locked because attendance history already exists.',
                ])->all(),
            ]);
        }
    }

    private function clockValue(mixed $value): string
    {
        return Carbon::parse((string) $value)->format('H:i:s');
    }
}
