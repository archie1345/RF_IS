<?php

namespace App\Http\Controllers\Training;

use App\Actions\Attendance\InitializeSessionAttendance;
use App\Actions\Sessions\CreateSession;
use App\Actions\Sessions\UpdateSession;
use App\Http\Controllers\Concerns\FormatsDisplayValues;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sessions\StoreSessionRequest;
use App\Http\Requests\Sessions\UpdateSessionRequest;
use App\Models\Athlete;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Coach;
use App\Models\CoachAttendance;
use App\Models\Group;
use App\Models\TrainingSession;
use App\Presenters\TrainingSessionRowPresenter;
use App\Services\SessionVisibilityService;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    use FormatsDisplayValues;

    public function __construct(
        private readonly SessionVisibilityService $sessionVisibility,
        private readonly TrainingSessionRowPresenter $sessionRows,
        private readonly CreateSession $createSession,
        private readonly UpdateSession $updateSession,
        private readonly InitializeSessionAttendance $initializeAttendance,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user, 401);
        $this->authorize('viewAny', TrainingSession::class);

        $currentCoachId = $this->sessionVisibility->coachProfileIdFor($user);
        $hasCoachPivot = $this->sessionVisibility->hasCoachPivotTable();
        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $visibility = $request->query('visibility', 'upcoming');
        $visibility = $visibility === 'past' ? 'archived' : $visibility;
        $visibility = in_array($visibility, ['upcoming', 'archived', 'all'], true) ? $visibility : 'upcoming';

        $with = [
            'primaryCoach.user:id,name',
            'branch:branch_id,branch_name',
            'group:group_id,group_name,schedule_mode,single_session_date,class_type',
        ];
        if ($hasCoachPivot) {
            $with[] = 'assignedCoaches.user:id,name';
        }

        $sessionsQuery = $this->sessionVisibility->visibleSessionsQuery($user)->with($with);
        $this->applySessionVisibility($sessionsQuery, $visibility, $today, $currentTime);

        $sessions = $sessionsQuery
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        $archivedCountQuery = $this->sessionVisibility->visibleSessionsQuery($user);
        $this->applySessionVisibility($archivedCountQuery, 'archived', $today, $currentTime);
        $archivedCount = $archivedCountQuery->count();

        $upcomingCountQuery = $this->sessionVisibility->visibleSessionsQuery($user);
        $this->applySessionVisibility($upcomingCountQuery, 'upcoming', $today, $currentTime);
        $upcomingCount = $upcomingCountQuery->count();

        return Inertia::render('training/TrainingSessionsPage', [
            'isAdmin' => $user->isAdmin(),
            'canCreate' => $user->isAdmin() || ($user->isCoach() && $currentCoachId !== null),
            'metrics' => [
                [
                    'label' => 'Scheduled sessions',
                    'value' => (string) $sessions->count(),
                    'detail' => $visibility === 'all'
                        ? 'All visible sessions'
                        : ($visibility === 'archived' ? 'Archived sessions only' : 'Current and future sessions'),
                    'tone' => 'info',
                ],
                [
                    'label' => 'Confirmed coverage',
                    'value' => (string) $sessions->where('status', 'CONFIRMED')->count(),
                    'detail' => 'Sessions fully staffed and approved',
                    'tone' => 'success',
                ],
                [
                    'label' => 'Need support',
                    'value' => (string) $sessions->where('status', 'NEEDS_ASSISTANT')->count(),
                    'detail' => 'Still waiting for coach support',
                    'tone' => 'warning',
                ],
            ],
            'filters' => [
                'visibility' => $visibility,
                'archived_count' => $archivedCount,
                'upcoming_count' => $upcomingCount,
                'all_count' => $archivedCount + $upcomingCount,
            ],
            'rows' => $sessions->map(function (TrainingSession $session) use ($currentCoachId, $user): array {
                return [
                    ...$this->sessionRows->row($session, $currentCoachId),
                    'can_manage' => $user->isAdmin() || $this->sessionVisibility->coachCanAccessSession($user, $session),
                ];
            })->values(),
            'branches' => $this->branchOptionsForSessionForm($user, $currentCoachId),
            'groups' => $this->groupOptionsForSessionForm($user, $currentCoachId),
            'coaches' => $user->isAdmin() ? $this->coachOptions() : [],
            'athletes' => $this->athleteOptionsForSessionForm($user, $currentCoachId),
        ]);
    }

    public function store(StoreSessionRequest $request): RedirectResponse
    {
        [$session, $defaultAbsentCount] = $this->createSession->handle($request->user(), $request->validated());

        ActivityLogger::log(
            $request,
            'session.created',
            'session',
            'Created training session',
            $session,
            [
                'title' => $session->title,
                'session_date' => $session->session_date,
                'default_absent_records' => $defaultAbsentCount,
            ],
        );

        return redirect()->route('sessions.index');
    }

    public function update(UpdateSessionRequest $request, TrainingSession $session): RedirectResponse
    {
        $updatedSession = $this->updateSession->handle($request->user(), $session, $request->validated());

        ActivityLogger::log(
            $request,
            'session.updated',
            'session',
            'Updated training session',
            $updatedSession,
            ['session_date' => $updatedSession->session_date, 'status' => $updatedSession->status],
        );

        return redirect()->route('sessions.index');
    }

    public function destroy(Request $request, TrainingSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        ActivityLogger::log(
            $request,
            'session.deleted',
            'session',
            'Deleted training session',
            $session,
            ['session_date' => $session->session_date, 'title' => $session->title],
        );

        $session->delete();

        return redirect()->route('sessions.index');
    }

    public function join(TrainingSession $session, Request $request): RedirectResponse
    {
        $this->authorize('join', $session);

        $coachId = $this->sessionVisibility->coachProfileIdFor($request->user());
        if (! $coachId) {
            return back()->withErrors(['coach_id' => 'Coach profile not found.']);
        }

        $session->assignedCoaches()->syncWithoutDetaching([$coachId]);

        ActivityLogger::log(
            $request,
            'session.coach.joined',
            'session',
            'Coach joined a session needing assistance',
            $session,
            ['coach_id' => $coachId],
        );

        return back();
    }

    public function resetOverride(Request $request, TrainingSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        $schedule = $session->weeklyTrainingSchedule()->with(['branch', 'group.coaches'])->first();
        if (! $schedule) {
            return back()->withErrors([
                'session' => 'Sesi ini tidak terhubung ke jadwal mingguan rutin.',
            ]);
        }

        if ($session->session_date && $session->session_date->toDateString() <= now()->toDateString()) {
            return back()->withErrors([
                'session' => 'Hanya sesi mendatang yang dapat direset ke template jadwal.',
            ]);
        }

        $coachIds = collect([$schedule->coach_id, $schedule->group?->coach_id])
            ->merge($schedule->group?->coaches?->pluck('coach_id') ?? collect())
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($session, $schedule, $coachIds): void {
            $payload = [
                'coach_id' => $coachIds[0] ?? $session->coach_id,
                'branch_id' => $schedule->branch_id,
                'group_id' => $schedule->group_id,
                'session_type' => $schedule->session_type,
                'dedicated_athlete_id' => $schedule->dedicated_athlete_id,
                'title' => $schedule->title,
                'location' => $schedule->location ?? $schedule->branch?->location,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'status' => 'CONFIRMED',
            ];

            if (Schema::hasColumn('training_sessions', 'is_manually_overridden')) {
                $payload['is_manually_overridden'] = false;
            }

            $session->forceFill($payload)->save();

            if ($this->sessionVisibility->hasCoachPivotTable()) {
                $session->assignedCoaches()->sync($coachIds);
            }
        });

        ActivityLogger::log(
            $request,
            'session.override_reset',
            'session',
            'Reset scheduled session overrides back to weekly template',
            $session,
            ['weekly_training_schedule_id' => $schedule->weekly_training_schedule_id],
        );

        return back()->with('status', 'Sesi berhasil dikembalikan ke template jadwal mingguan.');
    }

    public function attendanceSheet(TrainingSession $session): Response
    {
        $this->authorize('manageAttendance', $session);

        $with = [
            'primaryCoach.user:id,name',
            'branch:branch_id,branch_name',
            'group:group_id,group_name,class_type',
        ];
        if ($this->sessionVisibility->hasCoachPivotTable()) {
            $with[] = 'assignedCoaches.user:id,name';
        }
        $session->load($with);
        $isPrivateSession = $this->sessionUsesPrivateGroup($session);

        $this->initializeAttendance->handle($session);

        $attendance = Attendance::query()
            ->with('athlete.user:id,name')
            ->where('training_session_id', $session->training_session_id)
            ->orderBy('athlete_id')
            ->get();

        if (Schema::hasTable('coach_attendance')) {
            $assignedCoachIds = collect([$session->coach_id])
                ->filter()
                ->when(
                    $this->sessionVisibility->hasCoachPivotTable(),
                    fn (Collection $collection): Collection => $collection->merge($session->assignedCoaches->pluck('coach_id')),
                )
                ->unique()
                ->values();

            foreach ($assignedCoachIds as $coachId) {
                CoachAttendance::query()->firstOrCreate(
                    ['training_session_id' => $session->training_session_id, 'coach_id' => $coachId],
                    ['status' => 'NOT_TEACH'],
                );
            }
        }

        $coachAttendance = Schema::hasTable('coach_attendance')
            ? CoachAttendance::query()
                ->with('coach.user:id,name')
                ->where('training_session_id', $session->training_session_id)
                ->orderBy('coach_attendance_id')
                ->get()
            : collect();

        $athletePresentCount = $attendance->where('status', 'PRESENT')->count();
        $coachTeachCount = $coachAttendance
            ->filter(fn (CoachAttendance $record): bool => $record->status === 'TEACH' && $record->checked_at !== null)
            ->count();
        $qrActive = $session->attendance_token_hash !== null && $session->attendance_qr_revoked_at === null;

        return Inertia::render('attendance/SessionAttendancePage', [
            'session' => [
                'id' => $session->training_session_id,
                'uuid' => $session->uuid,
                'title' => $session->title,
                'date' => $this->formatIsoDate($session->session_date),
                'start_time' => $session->start_time ? Carbon::parse((string) $session->start_time)->format('H:i') : null,
                'end_time' => $session->end_time ? Carbon::parse((string) $session->end_time)->format('H:i') : null,
                'branch_id' => $session->branch_id,
                'group_id' => $session->group_id,
                'location' => $session->location,
                'status' => $session->status,
                'branch' => $session->branch?->branch_name ?? 'Unassigned',
                'group' => $session->group?->group_name ?? 'All groups',
                'coach' => $this->coachNames($session),
                'primary_coach_id' => $session->coach_id ? (string) $session->coach_id : null,
                'assigned_coach_ids' => $this->sessionVisibility->hasCoachPivotTable()
                    ? $session->assignedCoaches->pluck('coach_id')->map(fn ($id): string => (string) $id)->values()
                    : collect(array_filter([$session->coach_id]))->map(fn ($id): string => (string) $id)->values(),
                'is_manually_overridden' => (bool) ($session->is_manually_overridden ?? false),
                'is_private' => $isPrivateSession,
                'athlete_attendance_summary' => $athletePresentCount.' / '.$attendance->count(),
                'coach_attendance_summary' => $coachTeachCount.' / '.$coachAttendance->count(),
                'attendance_qr' => [
                    'is_active' => $qrActive,
                    'scan_url' => $qrActive && filled($session->attendance_qr_token)
                        ? $this->attendanceScanUrl((string) $session->attendance_qr_token)
                        : null,
                    'opens_at' => $session->attendance_opens_at?->toIso8601String(),
                    'closes_at' => $session->attendance_closes_at?->toIso8601String(),
                    'late_after_minutes' => data_get($session->metadata, 'attendance_late_after_minutes'),
                    'generated_at' => $session->attendance_qr_generated_at?->toIso8601String(),
                    'revoked_at' => $session->attendance_qr_revoked_at?->toIso8601String(),
                ],
            ],
            'rows' => $attendance->map(fn (Attendance $row): array => [
                'id' => 'ATT-'.$row->athlete_attendance_id,
                'route_id' => $row->uuid,
                'athlete' => $row->athlete?->user?->name ?? 'Unknown athlete',
                'status_value' => (string) $row->status,
                'status' => $this->attendanceBadge((string) $row->status),
                'location_warning' => (bool) ($row->location_warning ?? false),
                'distance_meters' => $row->distance_meters,
                'location_status' => $row->location_status,
            ])->values(),
            'branches' => Branch::query()->orderBy('branch_name')->get(['branch_id as value', 'branch_name as label']),
            'groups' => Group::query()->orderBy('group_name')->get(['group_id as value', 'group_name as label']),
            'coachRows' => $coachAttendance->map(fn (CoachAttendance $row): array => [
                'id' => 'SCA-'.$row->coach_attendance_id,
                'route_id' => $row->uuid,
                'coach' => $row->coach?->user?->name ?? 'Unknown coach',
                'status' => $row->status === 'TEACH' && $row->checked_at
                    ? $this->badge('Teach', 'success')
                    : $this->badge('Not checked in', 'neutral'),
                'checked_at' => $row->checked_at ? Carbon::parse((string) $row->checked_at)->format('d/m/Y H:i') : '-',
            ])->values(),
            'coachOptions' => (request()->user()?->isAdmin() || $isPrivateSession) ? $this->coachOptions() : collect(),
        ]);
    }

    public function addCoachAttendance(TrainingSession $session, Request $request): RedirectResponse
    {
        $this->authorize('manageAttendance', $session);

        $session->loadMissing('group:group_id,group_name,class_type');
        if (! $this->sessionUsesPrivateGroup($session)) {
            return back()->withErrors(['coach_id' => 'Coach selection is only available for private class sessions.']);
        }

        if (! Schema::hasTable('coach_attendance')) {
            return back()->withErrors(['coach_id' => 'Coach attendance table not ready. Run migrations first.']);
        }

        $validated = $request->validate([
            'coach_id' => [
                'required',
                Rule::exists('coaches', 'coach_id')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
        ]);

        CoachAttendance::query()->updateOrCreate(
            ['training_session_id' => $session->training_session_id, 'coach_id' => $validated['coach_id']],
            ['status' => 'TEACH', 'checked_at' => now()],
        );

        if ($this->sessionVisibility->hasCoachPivotTable()) {
            $session->assignedCoaches()->syncWithoutDetaching([$validated['coach_id']]);
        }

        return back();
    }

    public function updateCoachAttendance(Request $request, CoachAttendance $coachAttendance): RedirectResponse
    {
        $coachAttendance->loadMissing('trainingSession');
        abort_unless($coachAttendance->trainingSession, 404);
        $this->authorize('manageAttendance', $coachAttendance->trainingSession);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['TEACH', 'NOT_TEACH'])],
        ]);

        $coachAttendance->update([
            'status' => $validated['status'],
            'checked_at' => now(),
        ]);

        return back();
    }

    public function destroyCoachAttendance(Request $request, CoachAttendance $coachAttendance): RedirectResponse
    {
        $coachAttendance->loadMissing('trainingSession');
        abort_unless($coachAttendance->trainingSession, 404);
        $this->authorize('manageAttendance', $coachAttendance->trainingSession);

        $coachAttendance->delete();

        return back();
    }

    private function applySessionVisibility(
        Builder $query,
        string $visibility,
        string $today,
        string $currentTime,
    ): Builder {
        if ($visibility === 'upcoming') {
            return $query->where(function (Builder $query) use ($today, $currentTime): void {
                $query->whereDate('session_date', '>', $today)
                    ->orWhere(function (Builder $sameDay) use ($today, $currentTime): void {
                        $sameDay->whereDate('session_date', $today)
                            ->where(function (Builder $timeQuery) use ($currentTime): void {
                                $timeQuery->whereTime('end_time', '>=', $currentTime)
                                    ->orWhere(function (Builder $missingEndTime) use ($currentTime): void {
                                        $missingEndTime->whereNull('end_time')
                                            ->whereTime('start_time', '>=', $currentTime);
                                    });
                            });
                    });
            });
        }

        if ($visibility === 'archived') {
            return $query->where(function (Builder $query) use ($today, $currentTime): void {
                $query->whereDate('session_date', '<', $today)
                    ->orWhere(function (Builder $sameDay) use ($today, $currentTime): void {
                        $sameDay->whereDate('session_date', $today)
                            ->where(function (Builder $timeQuery) use ($currentTime): void {
                                $timeQuery->whereTime('end_time', '<', $currentTime)
                                    ->orWhere(function (Builder $missingEndTime) use ($currentTime): void {
                                        $missingEndTime->whereNull('end_time')
                                            ->whereTime('start_time', '<', $currentTime);
                                    });
                            });
                    });
            });
        }

        return $query;
    }

    private function attendanceBadge(string $status): array
    {
        return match ($status) {
            'PRESENT' => $this->badge('Present', 'success'),
            'EXCUSED' => $this->badge('Excused', 'info'),
            'LATE' => $this->badge('Late', 'warning'),
            default => $this->badge('Absent', 'danger'),
        };
    }

    private function coachNames(TrainingSession $session): string
    {
        $names = collect();
        if ($session->primaryCoach?->user?->name) {
            $names->push($session->primaryCoach->user->name);
        }

        $assistantNames = $this->sessionVisibility->hasCoachPivotTable()
            ? $session->assignedCoaches
                ->map(fn (Coach $coach) => $coach->user?->name)
                ->filter()
                ->values()
            : collect();

        return $names
            ->concat($assistantNames)
            ->unique()
            ->join(', ') ?: 'Unassigned';
    }

    private function sessionUsesPrivateGroup(TrainingSession $session): bool
    {
        return strtolower((string) ($session->session_type ?? '')) === 'private'
            || strtolower((string) ($session->group?->class_type ?? '')) === 'private';
    }

    private function coachOptions(): Collection
    {
        return Coach::query()
            ->where('status', 'active')
            ->with('user:id,name')
            ->get()
            ->map(fn (Coach $coach): array => [
                'value' => $coach->coach_id,
                'label' => $coach->user?->name ?? 'Unknown coach',
            ])
            ->sortBy('label')
            ->values();
    }

    private function attendanceScanUrl(string $token): string
    {
        $relativeUrl = route('attendance.scan.show', $token, false);
        $host = request()->getHost();

        if (app()->environment('local') || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return url($relativeUrl);
        }

        return secure_url($relativeUrl);
    }

    private function branchOptionsForSessionForm($user, ?string $coachId): Collection
    {
        $query = Branch::query()->where('is_active', true)->orderBy('branch_name');

        if (! $user->isAdmin() && $coachId) {
            $query->whereIn(
                'branch_id',
                Group::query()->assignedToCoach($coachId)->where('is_active', true)->select('branch_id'),
            );
        }

        return $query->get(['branch_id as value', 'branch_name as label'])->values();
    }

    private function groupOptionsForSessionForm($user, ?string $coachId): Collection
    {
        $query = Group::query()->where('is_active', true)->orderBy('group_name');

        if (! $user->isAdmin()) {
            $query->assignedToCoach($coachId);
        }

        return $query->get(['group_id as value', 'group_name as label'])->values();
    }

    private function athleteOptionsForSessionForm($user, ?string $coachId): Collection
    {
        $query = Athlete::query()->with('user:id,name');

        if (! $user->isAdmin()) {
            if (! $coachId) {
                return collect();
            }

            $query->where(function (Builder $athletes) use ($coachId): void {
                $athletes->whereHas('group', fn (Builder $group) => $group->assignedToCoach($coachId))
                    ->orWhereHas('privateGroups', fn (Builder $group) => $group->assignedToCoach($coachId));
            });
        }

        return $query->get()
            ->map(fn (Athlete $athlete): array => [
                'value' => $athlete->athlete_id,
                'label' => $athlete->user?->name ?? ('Atlet #'.$athlete->athlete_id),
            ])
            ->sortBy('label')
            ->values();
    }

    private function formatIsoDate(mixed $value): string
    {
        return Carbon::parse((string) $value)->format('Y-m-d');
    }
}
