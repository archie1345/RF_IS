<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Attendance\InitializeSessionAttendance;
use App\Actions\Sessions\GenerateWeeklyTrainingSessions;
use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Group;
use App\Models\TrainingHoliday;
use App\Models\TrainingSession;
use App\Models\WeeklyTrainingSchedule;
use App\Support\ActivityLogger;
use App\Support\Domain\BeltRank;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassGroupController extends Controller
{
    private const CLASS_TYPES = ['reguler', 'prestasi', 'private', 'pemula', 'sparring'];

    private const SCHEDULE_MODES = ['weekly', 'one_day'];

    public function __construct(
        private readonly GenerateWeeklyTrainingSessions $sessionGenerator,
        private readonly InitializeSessionAttendance $initializeAttendance,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $request->user()?->isCoach(), 403);

        $validated = $this->validatedGroup($request);
        $this->validateClassScope($request, $validated);

        [$group, $result] = DB::transaction(function () use ($validated): array {
            $group = Group::query()->create($this->payload($validated));
            $this->syncCoaches($group, $validated);
            $this->syncPrivateAthletes($group, $validated);
            $result = $this->syncSessionsForGroup($group->refresh(), collect(), $validated['weekly_slots'] ?? null);

            return [$group->refresh(), $result];
        });

        ActivityLogger::log($request, 'training.class.created', 'training', 'Created class', $group, [
            'group_name' => $group->group_name,
            'training_group_id' => $group->training_group_id,
            'coach_ids' => $this->coachIds($validated),
            'private_athlete_ids' => $this->privateAthleteIds($validated),
            'schedule_mode' => $group->schedule_mode,
            'auto_created_sessions' => $result['created'],
        ]);

        return back()->with('status', $this->sessionSyncMessage('Class saved', $group, $result));
    }

    public function update(Request $request, Group $group): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $this->validatedGroup($request, $group);
        $this->validateClassScope($request, $validated);

        [$group, $result] = DB::transaction(function () use ($group, $validated): array {
            $existingSchedules = WeeklyTrainingSchedule::query()
                ->where('group_id', $group->group_id)
                ->lockForUpdate()
                ->get();

            $group->update($this->payload($validated));
            $this->syncCoaches($group, $validated);
            $this->syncPrivateAthletes($group, $validated);
            $result = $this->syncSessionsForGroup($group->refresh(), $existingSchedules, $validated['weekly_slots'] ?? null);

            return [$group->refresh(), $result];
        });

        ActivityLogger::log($request, 'training.class.updated', 'training', 'Updated class', $group, [
            'group_name' => $group->group_name,
            'training_group_id' => $group->training_group_id,
            'coach_ids' => $this->coachIds($validated),
            'private_athlete_ids' => $this->privateAthleteIds($validated),
            'schedule_mode' => $group->schedule_mode,
            'auto_created_sessions' => $result['created'],
            'updated_future_sessions' => $result['updated'],
            'removed_future_sessions' => $result['removed'],
        ]);

        return back()->with('status', $this->sessionSyncMessage('Class updated', $group, $result));
    }

    public function athletes(Request $request, Group $group): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin() || $user?->isCoach(), 403);

        if ($user?->isCoach() && ! $user->isAdmin()) {
            $coachId = $user->coachProfile?->coach_id;
            abort_unless(
                $coachId && Group::query()->assignedToCoach($coachId)->whereKey($group->group_id)->exists(),
                403,
            );
        }

        if (($group->class_type ?? null) === 'private') {
            $group->load([
                'privateAthletes.user:id,name',
                'privateAthletes.branch:branch_id,branch_name',
                'privateAthletes.trainingGroup',
            ]);

            return response()->json([
                'athletes' => $this->athletePayloadFromCollection($group->privateAthletes),
            ]);
        }

        $group->load([
            'athletes.user:id,name',
            'athletes.branch:branch_id,branch_name',
            'athletes.trainingGroup',
        ]);

        return response()->json([
            'athletes' => $this->athletePayload($group),
        ]);
    }

    public function destroy(Request $request, Group $group): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        [$deactivated, $removed] = DB::transaction(function () use ($group): array {
            $lockedGroup = Group::query()->lockForUpdate()->findOrFail($group->group_id);
            $hasAthletes = $lockedGroup->athletes()->exists() || $lockedGroup->privateAthletes()->exists();
            $hasSessions = TrainingSession::withTrashed()
                ->where('group_id', $lockedGroup->group_id)
                ->exists();
            $schedules = WeeklyTrainingSchedule::withTrashed()
                ->where('group_id', $lockedGroup->group_id)
                ->get();

            if ($hasAthletes || $hasSessions) {
                $lockedGroup->update(['is_active' => false]);
                $removed = 0;
                foreach ($schedules as $schedule) {
                    $schedule->update(['is_active' => false]);
                    $removed += $this->sessionGenerator->removeFutureSessionsForSchedule($schedule);
                }
                $removed += $this->removeFutureOneDaySessions($lockedGroup);

                return [true, $removed];
            }

            $removed = 0;
            foreach ($schedules as $schedule) {
                $removed += $this->sessionGenerator->removeFutureSessionsForSchedule($schedule);
                $schedule->delete();
            }
            $removed += $this->removeFutureOneDaySessions($lockedGroup);
            $lockedGroup->privateAthletes()->detach();
            $lockedGroup->coaches()->detach();
            $lockedGroup->delete();

            return [false, $removed];
        });

        ActivityLogger::log(
            $request,
            $deactivated ? 'training.class.deactivated' : 'training.class.deleted',
            'training',
            $deactivated ? 'Deactivated class with history' : 'Deleted unused class',
            $group,
            ['group_name' => $group->group_name, 'removed_future_sessions' => $removed],
        );

        if ($deactivated) {
            return back()->with(
                'status',
                "Class has linked athletes or sessions, so it was deactivated instead of deleted. Removed {$removed} future sessions; past sessions were kept.",
            );
        }

        return back()->with('status', 'Class deleted.');
    }

    private function validatedGroup(Request $request, ?Group $group = null): array
    {
        if (! $request->has('coach_ids') && $request->filled('coach_id')) {
            $request->merge(['coach_ids' => [$request->input('coach_id')]]);
        }

        if ($request->user()?->isCoach() && ! $request->user()?->isAdmin()) {
            $coachId = $request->user()?->coachProfile?->coach_id;
            if (! $coachId) {
                throw ValidationException::withMessages([
                    'coach_ids' => 'An active coach profile is required to create a class.',
                ]);
            }

            $request->merge([
                'coach_ids' => collect($request->input('coach_ids', []))
                    ->push($coachId)
                    ->filter()
                    ->map(fn ($id) => (string) $id)
                    ->unique()
                    ->values()
                    ->all(),
            ]);
        }

        if ($request->input('schedule_mode', 'weekly') === 'weekly' && is_array($request->input('weekly_slots')) && $request->input('weekly_slots') !== []) {
            $firstSlot = $request->input('weekly_slots.0');
            if (is_array($firstSlot)) {
                $request->merge([
                    'day_of_week' => $firstSlot['day_of_week'] ?? $request->input('day_of_week'),
                    'start_time' => $firstSlot['start_time'] ?? $request->input('start_time'),
                    'end_time' => $firstSlot['end_time'] ?? $request->input('end_time'),
                ]);
            }
        }

        $branchId = $request->input('branch_id');

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('class_groups', 'group_name')
                    ->where(fn ($query) => $query
                        ->where('branch_id', $branchId)
                        ->whereNull('deleted_at'))
                    ->ignore($group?->group_id, 'group_id'),
            ],
            'training_group_id' => [
                'nullable',
                'required_unless:class_type,private',
                Rule::exists('training_groups', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'class_type' => ['required', 'string', Rule::in(self::CLASS_TYPES)],
            'schedule_mode' => ['required', 'string', Rule::in(self::SCHEDULE_MODES)],
            'single_session_date' => ['nullable', 'required_if:schedule_mode,one_day', 'date'],
            'coach_ids' => ['required', 'array', 'min:1'],
            'coach_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('coaches', 'coach_id')->where(fn ($query) => $query
                    ->where('status', 'active')
                    ->whereNull('deleted_at')),
            ],
            'dedicated_athlete_ids' => [
                'nullable',
                'exclude_unless:class_type,private',
                'required_if:class_type,private',
                'array',
                'min:1',
            ],
            'dedicated_athlete_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('athletes', 'athlete_id')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'branch_id' => [
                'required',
                Rule::exists('branches', 'branch_id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'day_of_week' => ['nullable', 'required_if:schedule_mode,weekly', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'weekly_slots' => ['nullable', 'array', 'min:1'],
            'weekly_slots.*.id' => ['nullable', 'integer'],
            'weekly_slots.*.day_of_week' => ['required_with:weekly_slots', 'integer', 'between:1,7'],
            'weekly_slots.*.start_time' => ['required_with:weekly_slots', 'date_format:H:i'],
            'weekly_slots.*.end_time' => ['required_with:weekly_slots', 'date_format:H:i'],
            'min_belt' => ['nullable', 'string', Rule::in(BeltRank::values())],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['weekly_slots'])) {
            $seen = [];
            foreach ($validated['weekly_slots'] as $index => $slot) {
                if (($slot['end_time'] ?? '') <= ($slot['start_time'] ?? '')) {
                    throw ValidationException::withMessages([
                        "weekly_slots.{$index}.end_time" => 'Jam selesai harus setelah jam mulai.',
                    ]);
                }

                $key = ($slot['day_of_week'] ?? '').'|'.($slot['start_time'] ?? '').'|'.($slot['end_time'] ?? '');
                if (in_array($key, $seen, true)) {
                    throw ValidationException::withMessages([
                        "weekly_slots.{$index}.day_of_week" => 'Slot jadwal mingguan tidak boleh duplikat.',
                    ]);
                }
                $seen[] = $key;
            }
        }

        return $validated;
    }

    private function validateClassScope(Request $request, array $validated): void
    {
        if (
            ($validated['schedule_mode'] ?? null) === 'one_day'
            && TrainingHoliday::blocksDateAndBranch(
                Carbon::parse((string) $validated['single_session_date'])->toDateString(),
                (int) $validated['branch_id'],
            )
        ) {
            throw ValidationException::withMessages([
                'single_session_date' => 'The selected branch has a holiday on this date.',
            ]);
        }

        if (($validated['class_type'] ?? null) === 'private') {
            $invalidAthlete = Athlete::query()
                ->whereIn('athlete_id', $this->privateAthleteIds($validated))
                ->where('branch_id', '!=', $validated['branch_id'])
                ->exists();

            if ($invalidAthlete) {
                throw ValidationException::withMessages([
                    'dedicated_athlete_ids' => 'Every private athlete must belong to the selected branch.',
                ]);
            }
        }

        if ($request->user()?->isCoach() && ! $request->user()?->isAdmin()) {
            $coachId = (string) $request->user()?->coachProfile?->coach_id;
            if (! in_array($coachId, $this->coachIds($validated), true)) {
                throw ValidationException::withMessages([
                    'coach_ids' => 'The creating coach must remain assigned to the class.',
                ]);
            }
        }
    }

    private function payload(array $validated): array
    {
        $classType = str($validated['class_type'] ?? 'reguler')->lower()->slug('_')->toString();
        $scheduleMode = in_array($validated['schedule_mode'] ?? 'weekly', self::SCHEDULE_MODES, true)
            ? $validated['schedule_mode']
            : 'weekly';
        $singleSessionDate = $scheduleMode === 'one_day' ? ($validated['single_session_date'] ?? null) : null;
        $privateAthleteIds = $this->privateAthleteIds($validated);
        $primaryPrivateAthleteId = $classType === 'private' ? ($privateAthleteIds[0] ?? null) : null;
        $coachIds = $this->coachIds($validated);

        if ($scheduleMode === 'one_day' && $singleSessionDate) {
            $validated['day_of_week'] = Carbon::parse($singleSessionDate)->isoWeekday();
        }

        return [
            'group_name' => trim($validated['name']),
            'training_group_id' => $classType === 'private' ? null : ($validated['training_group_id'] ?? null),
            'class_type' => $classType,
            'schedule_mode' => $scheduleMode,
            'single_session_date' => $singleSessionDate,
            'coach_id' => $coachIds[0] ?? null,
            'dedicated_athlete_id' => $primaryPrivateAthleteId,
            'branch_id' => $validated['branch_id'],
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'min_belt' => BeltRank::normalize($validated['min_belt'] ?? null) ?: null,
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? true) && $this->canActivate($validated),
        ];
    }

    private function syncCoaches(Group $group, array $validated): void
    {
        $group->coaches()->sync($this->coachIds($validated));
    }

    private function coachIds(array $validated): array
    {
        return collect($validated['coach_ids'] ?? [])
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function classCoachIds(Group $group): array
    {
        $group->loadMissing('coaches');

        return collect([$group->coach_id])
            ->merge($group->coaches->pluck('coach_id'))
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function syncPrivateAthletes(Group $group, array $validated): void
    {
        if (($validated['class_type'] ?? null) !== 'private') {
            $group->privateAthletes()->detach();

            return;
        }

        $group->privateAthletes()->sync($this->privateAthleteIds($validated));
    }

    private function privateAthleteIds(array $validated): array
    {
        return collect($validated['dedicated_athlete_ids'] ?? [])
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return array{created:int, skipped:int, updated:int, removed:int, from:string, to:string} */
    private function syncSessionsForGroup(
        Group $group,
        ?\Illuminate\Support\Collection $previousSchedules = null,
        ?array $weeklySlots = null,
    ): array {
        $previousSchedules ??= WeeklyTrainingSchedule::query()->where('group_id', $group->group_id)->get();

        if (($group->schedule_mode ?? 'weekly') === 'one_day') {
            $removed = 0;
            foreach ($previousSchedules as $previousSchedule) {
                $previousSchedule->update(['is_active' => false]);
                $removed += $this->sessionGenerator->removeFutureSessionsForSchedule($previousSchedule);
            }
            $result = $this->syncOneDaySession($group);
            $result['removed'] += $removed;

            return $result;
        }

        [$schedules, $removedFromDeletedSlots] = $this->syncWeeklySchedules($group, $previousSchedules, $weeklySlots);
        $result = $this->generateSessionsForSchedules($schedules);
        $result['removed'] += $removedFromDeletedSlots + $this->removeFutureOneDaySessions($group);

        return $result;
    }

    /**
     * @return array{0: \Illuminate\Support\Collection<int, WeeklyTrainingSchedule>, 1: int}
     */
    private function syncWeeklySchedules(
        Group $group,
        \Illuminate\Support\Collection $existingSchedules,
        ?array $weeklySlots = null,
    ): array {
        $group->loadMissing('branch', 'trainingGroup', 'privateAthletes', 'coaches');
        $isPrivate = ($group->class_type ?? null) === 'private';
        $privateAthleteIds = $group->privateAthletes->pluck('athlete_id')->filter()->values();
        $coachIds = collect($this->classCoachIds($group));
        $slots = $weeklySlots !== null && $weeklySlots !== []
            ? $weeklySlots
            : [[
                'id' => $existingSchedules->first()?->weekly_training_schedule_id,
                'day_of_week' => $group->day_of_week,
                'start_time' => $group->start_time ? substr((string) $group->start_time, 0, 5) : null,
                'end_time' => $group->end_time ? substr((string) $group->end_time, 0, 5) : null,
            ]];

        $hasValidSlot = collect($slots)->every(fn (array $slot): bool => filled($slot['day_of_week'] ?? null)
            && filled($slot['start_time'] ?? null)
            && filled($slot['end_time'] ?? null));

        $isSchedulable = (bool) (
            ($group->schedule_mode ?? 'weekly') === 'weekly'
            && $group->is_active
            && ($isPrivate || ($group->training_group_id && $group->trainingGroup?->is_active))
            && $group->branch?->is_active
            && $group->branch_id
            && $hasValidSlot
            && $coachIds->isNotEmpty()
            && (! $isPrivate || $privateAthleteIds->isNotEmpty())
        );

        if (! $isSchedulable) {
            $removed = 0;
            foreach ($existingSchedules as $existingSchedule) {
                $existingSchedule->update(['is_active' => false]);
                $removed += $this->sessionGenerator->removeFutureSessionsForSchedule($existingSchedule);
            }

            return [collect(), $removed];
        }

        $sessionType = str($group->class_type ?? 'reguler')->lower()->slug('_')->toString();
        $synced = collect();
        $keptIds = [];

        foreach ($slots as $slot) {
            $slotId = ! empty($slot['id']) ? (int) $slot['id'] : null;
            $target = $slotId
                ? $existingSchedules->firstWhere('weekly_training_schedule_id', $slotId)
                : $existingSchedules->first(function (WeeklyTrainingSchedule $candidate) use ($slot, &$keptIds): bool {
                    return ! in_array($candidate->weekly_training_schedule_id, $keptIds, true)
                        && (int) $candidate->day_of_week === (int) $slot['day_of_week']
                        && substr((string) $candidate->start_time, 0, 5) === substr((string) $slot['start_time'], 0, 5)
                        && substr((string) $candidate->end_time, 0, 5) === substr((string) $slot['end_time'], 0, 5);
                });

            if (! $target && $weeklySlots === null) {
                $target = $existingSchedules->first();
            }

            $attributes = [
                'title' => $group->group_name,
                'branch_id' => $group->branch_id,
                'group_id' => $group->group_id,
                'dedicated_athlete_id' => $sessionType === 'private' ? $privateAthleteIds->first() : null,
                'coach_id' => $coachIds->first(),
                'session_type' => $sessionType,
                'day_of_week' => (int) $slot['day_of_week'],
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'location' => $group->branch?->location ?? $group->branch?->branch_name,
                'is_active' => true,
            ];

            if ($target) {
                $target->update($attributes);
            } else {
                $target = WeeklyTrainingSchedule::query()->create($attributes);
            }

            $keptIds[] = $target->weekly_training_schedule_id;
            $synced->push($target);
        }

        $removed = 0;
        if ($weeklySlots !== null) {
            foreach ($existingSchedules as $existingSchedule) {
                if (! in_array($existingSchedule->weekly_training_schedule_id, $keptIds, true)) {
                    $existingSchedule->update(['is_active' => false]);
                    $removed += $this->sessionGenerator->removeFutureSessionsForSchedule($existingSchedule);
                    $existingSchedule->delete();
                }
            }
        }

        return [$synced, $removed];
    }

    /** @return array{created:int, skipped:int, updated:int, removed:int, from:string, to:string} */
    private function generateSessionsForSchedules(\Illuminate\Support\Collection $schedules): array
    {
        if ($schedules->isEmpty()) {
            return $this->emptySessionSyncResult();
        }

        return $this->sessionGenerator->handle(
            now()->startOfDay(),
            now()->copy()->addDays(14)->endOfDay(),
            $schedules->pluck('weekly_training_schedule_id')->all(),
        );
    }

    /** @return array{created:int, skipped:int, updated:int, removed:int, from:string, to:string} */
    private function syncOneDaySession(Group $group): array
    {
        $result = $this->emptySessionSyncResult();
        $group->loadMissing('branch', 'trainingGroup', 'privateAthletes', 'coaches');

        if (! $this->isOneDaySchedulable($group)) {
            $result['removed'] += $this->removeFutureOneDaySessions($group);

            return $result;
        }

        $date = Carbon::parse((string) $group->single_session_date)->startOfDay();
        $result['from'] = $date->toDateString();
        $result['to'] = $date->toDateString();
        $result['removed'] += $this->removeFutureOneDaySessions($group, $date);
        $coachIds = $this->classCoachIds($group);

        $session = TrainingSession::query()->updateOrCreate(
            [
                'group_id' => $group->group_id,
                'session_date' => $date->toDateString(),
            ],
            [
                'title' => $group->group_name,
                'branch_id' => $group->branch_id,
                'coach_id' => $coachIds[0],
                'dedicated_athlete_id' => ($group->class_type ?? null) === 'private'
                    ? $group->privateAthletes->pluck('athlete_id')->first()
                    : null,
                'session_type' => $group->class_type ?? 'reguler',
                'start_time' => $group->start_time,
                'end_time' => $group->end_time,
                'location' => $group->branch?->location ?? $group->branch?->branch_name,
                'status' => 'CONFIRMED',
                'max_participants' => null,
                'metadata' => ['class_schedule_mode' => 'one_day'],
            ],
        );

        $this->syncSessionCoaches($session, $coachIds);
        $session->loadMissing('group.trainingGroup', 'group.privateAthletes', 'branch');
        if ($this->initializeAttendance->shouldPreInitialize($session)) {
            $this->initializeAttendance->handle($session);
        }
        $result[$session->wasRecentlyCreated ? 'created' : 'updated']++;

        return $result;
    }

    private function syncSessionCoaches(TrainingSession $session, array $coachIds): void
    {
        if (! Schema::hasTable('training_session_coaches')) {
            return;
        }

        $session->assignedCoaches()->sync($coachIds);
    }

    private function isOneDaySchedulable(Group $group): bool
    {
        $isPrivate = ($group->class_type ?? null) === 'private';

        return (bool) (
            ($group->schedule_mode ?? 'weekly') === 'one_day'
            && $group->is_active
            && $group->single_session_date
            && ($isPrivate || ($group->training_group_id && $group->trainingGroup?->is_active))
            && $group->branch?->is_active
            && $group->branch_id
            && $group->start_time
            && $group->end_time
            && $this->classCoachIds($group) !== []
            && (! $isPrivate || $group->privateAthletes->isNotEmpty())
        );
    }

    private function removeFutureOneDaySessions(Group $group, ?CarbonInterface $exceptDate = null): int
    {
        $query = TrainingSession::query()
            ->where('group_id', $group->group_id)
            ->whereDate('session_date', '>=', now()->toDateString())
            ->whereJsonContains('metadata->class_schedule_mode', 'one_day');

        if ($exceptDate) {
            $query->whereDate('session_date', '!=', $exceptDate->toDateString());
        }

        $sessions = $query->get();
        $count = $sessions->count();
        $sessions->each->delete();

        return $count;
    }

    private function emptySessionSyncResult(): array
    {
        return [
            'created' => 0,
            'skipped' => 0,
            'updated' => 0,
            'removed' => 0,
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ];
    }

    private function sessionSyncMessage(string $prefix, Group $group, array $result): string
    {
        if (! $group->is_active) {
            return $prefix.'. Class is inactive, so future sessions were not generated.';
        }

        return "{$prefix}. Sessions created: {$result['created']}, updated: {$result['updated']}, skipped: {$result['skipped']}, removed: {$result['removed']}.";
    }

    private function canActivate(array $validated): bool
    {
        $classType = str($validated['class_type'] ?? 'reguler')->lower()->slug('_')->toString();
        $scheduleMode = $validated['schedule_mode'] ?? 'weekly';

        return filled($validated['name'] ?? null)
            && filled($validated['branch_id'] ?? null)
            && filled($validated['start_time'] ?? null)
            && filled($validated['end_time'] ?? null)
            && count($this->coachIds($validated)) > 0
            && ($scheduleMode === 'one_day'
                ? filled($validated['single_session_date'] ?? null)
                : filled($validated['day_of_week'] ?? null))
            && ($classType === 'private'
                ? count($this->privateAthleteIds($validated)) > 0
                : filled($validated['training_group_id'] ?? null));
    }

    private function athletePayload(Group $group): \Illuminate\Support\Collection
    {
        return $this->athletePayloadFromCollection($group->athletes ?? collect());
    }

    private function athletePayloadFromCollection($athletes): \Illuminate\Support\Collection
    {
        return collect($athletes)
            ->sortBy(fn (Athlete $athlete) => $athlete->user?->name ?? '')
            ->map(fn (Athlete $athlete) => [
                'id' => $athlete->athlete_id,
                'name' => $athlete->user?->name ?? ('Atlet #'.$athlete->athlete_id),
                'geup' => $athlete->geup,
                'branch' => $athlete->branch?->branch_name,
                'training_group' => $athlete->trainingGroup?->name ?? $athlete->group?->trainingGroup?->name,
            ])
            ->values();
    }
}
