<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Training\Concerns\BuildsTrainingPayloads;
use App\Models\Athlete;
use App\Models\Branch;
use App\Models\Group;
use App\Models\TrainingGroup;
use App\Models\WeeklyTrainingSchedule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrainingClassController extends Controller
{
    use BuildsTrainingPayloads;

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->isAdmin() || $user?->isCoach(), 403);

        $weeklySchedules = WeeklyTrainingSchedule::query()->get();
        $groupsQuery = Group::query()
            ->with([
                'branch',
                'trainingGroup',
                'coach.user',
                'coaches.user:id,name',
                'privateAthletes.user:id,name',
                'privateAthletes.branch:branch_id,branch_name',
                'privateAthletes.trainingGroup',
                'athletes.user',
                'athletes.branch',
                'athletes.trainingGroup',
                'trainingSessions' => fn ($query) => $query
                    ->with([
                        'branch:branch_id,branch_name',
                        'primaryCoach.user:id,name',
                        'assignedCoaches.user:id,name',
                    ])
                    ->orderByDesc('session_date')
                    ->orderByDesc('start_time'),
            ])
            ->withCount('athletes')
            ->orderBy('group_name');
        if (! $user?->isAdmin()) {
            $groupsQuery->assignedToCoach($user?->coachProfile?->coach_id);
        }
        $groups = $groupsQuery->get();
        $branches = Branch::query()->where('is_active', true)->orderBy('branch_name')->get();
        $trainingGroups = TrainingGroup::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(name) != ?', ['private'])
            ->orderBy('name')
            ->get();
        $athletesQuery = Athlete::query()
            ->with(['user:id,name', 'branch:branch_id,branch_name', 'trainingGroup'])
            ->orderBy('athlete_id');
        if (! $user?->isAdmin()) {
            $groupIds = $groups->pluck('group_id');
            $privateAthleteIds = $groups->flatMap(fn (Group $group) => $group->privateAthletes->pluck('athlete_id'));
            $athletesQuery->where(fn ($query) => $query
                ->whereIn('group_id', $groupIds)
                ->orWhereIn('athlete_id', $privateAthleteIds));
        }
        $athletes = $athletesQuery->get();

        return Inertia::render('admin/AdminClassesPage', [
            'title' => 'Kelas Latihan',
            'subtitle' => $user?->isCoach()
                ? 'Coach bisa menambahkan kelas latihan dan memilih satu atau beberapa pelatih. Admin tetap mengelola edit dan hapus kelas.'
                : 'Master data kelas, peserta, jadwal, dan satu atau beberapa pelatih yang menangani kelas.',
            'classes' => $this->groupPayload($groups, $weeklySchedules),
            'branchOptions' => $branches->map(fn (Branch $branch) => ['value' => $branch->branch_id, 'label' => $branch->branch_name])->values(),
            'trainingGroupOptions' => $trainingGroups->map(fn (TrainingGroup $group) => ['value' => $group->id, 'label' => $group->name])->values(),
            'athleteOptions' => $athletes->map(fn (Athlete $athlete) => [
                'value' => $athlete->athlete_id,
                'label' => trim(($athlete->user?->name ?? 'Unknown athlete').' · '.($athlete->trainingGroup?->name ?? 'No category').' · '.($athlete->branch?->branch_name ?? 'No branch')),
            ])->values(),
            'coachOptions' => $this->coachOptions(),
            'beltOptions' => $this->beltOptions(),
            'canCreateClasses' => (bool) ($user?->isAdmin() || $user?->isCoach()),
            'canEditClasses' => (bool) $user?->isAdmin(),
            'canDeleteClasses' => (bool) $user?->isAdmin(),
        ]);
    }
}
