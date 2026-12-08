<?php

use App\Actions\Sessions\GenerateWeeklyTrainingSessions;
use App\Models\Athlete;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Coach;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Group;
use App\Models\Payment;
use App\Models\TrainingGroup;
use App\Models\TrainingHoliday;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\WeeklyTrainingSchedule;
use App\Services\GeofenceService;
use App\Services\SessionEligibilityService;
use App\Support\Domain\AttendanceStatus;
use App\Support\Domain\SessionStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Carbon::setTestNow('2026-12-07 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('auto-provisions athlete profiles on account creation and blocks QR check-in until branch is assigned', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branch = Branch::query()->create(['branch_name' => 'Provision Branch', 'location' => 'Malang', 'is_active' => true]);
    $group = Group::query()->create(['group_name' => 'Provision Group', 'branch_id' => $branch->branch_id, 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('admin.accounts.store'), [
            'name' => 'New Athlete',
            'email' => 'new-athlete@example.com',
            'roles' => ['athlete'],
            'status' => User::ACCOUNT_STATUS_ACTIVE,
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])
        ->assertRedirect();

    $athleteUser = User::query()->where('email', 'new-athlete@example.com')->firstOrFail();
    $athlete = $athleteUser->athleteProfile;

    expect($athlete)->not->toBeNull()
        ->and($athlete?->branch_id)->toBeNull()
        ->and($athlete?->group_id)->toBeNull();

    $session = TrainingSession::query()->create([
        'coach_id' => $coach->coach_id,
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'title' => 'Morning Class',
        'session_date' => '2026-12-07',
        'start_time' => '16:00:00',
        'end_time' => '17:30:00',
        'status' => SessionStatus::CONFIRMED,
    ]);

    $reason = app(SessionEligibilityService::class)->denialReason($athlete, $session);
    expect($reason)->toBe('Assign a training branch to this athlete profile before checking in.');
});

it('supports multi-slot weekly schedule creation on a single class', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branch = Branch::query()->create(['branch_name' => 'MultiSlot Branch', 'location' => 'Malang', 'is_active' => true]);
    $trainingGroup = TrainingGroup::query()->create(['name' => 'MultiSlot Category', 'is_active' => true]);

    $this->actingAs($admin)
        ->from(route('admin.classes'))
        ->post(route('admin.groups.store'), [
            'name' => 'Kelas Selasa Kamis',
            'training_group_id' => $trainingGroup->id,
            'class_type' => 'reguler',
            'schedule_mode' => 'weekly',
            'branch_id' => $branch->branch_id,
            'coach_ids' => [$coach->coach_id],
            'weekly_slots' => [
                ['day_of_week' => 2, 'start_time' => '16:00', 'end_time' => '17:30'],
                ['day_of_week' => 4, 'start_time' => '18:00', 'end_time' => '19:30'],
            ],
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.classes'));

    $group = Group::query()->where('group_name', 'Kelas Selasa Kamis')->firstOrFail();
    $schedules = WeeklyTrainingSchedule::query()->where('group_id', $group->group_id)->orderBy('day_of_week')->get();

    expect($schedules)->toHaveCount(2)
        ->and($schedules->pluck('day_of_week')->all())->toBe([2, 4])
        ->and(TrainingSession::query()->where('group_id', $group->group_id)->count())->toBe(2);
});

it('allows a pure admin without a coach profile to create a confirmed session with a coach picker', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branch = Branch::query()->create(['branch_name' => 'Admin Session Branch', 'location' => 'Surabaya', 'is_active' => true]);
    $group = Group::query()->create(['group_name' => 'Admin Session Group', 'branch_id' => $branch->branch_id, 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('sessions.store'), [
            'branch_id' => $branch->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'coach_ids' => [$coach->coach_id],
            'title' => 'Admin Scheduled Session',
            'session_date' => '2026-12-10',
            'start_time' => '16:00',
            'end_time' => '17:30',
            'status' => SessionStatus::CONFIRMED,
            'session_type' => 'regular',
        ])
        ->assertRedirect(route('sessions.index'));

    $session = TrainingSession::query()->where('title', 'Admin Scheduled Session')->firstOrFail();

    expect($session->coach_id)->toBe($coach->coach_id)
        ->and($session->status)->toBe(SessionStatus::CONFIRMED)
        ->and($session->coaches()->where('coach_id', $coach->coach_id)->exists())->toBeTrue();
});

it('respects training holidays and manual session overrides during weekly generation and supports resetting overrides', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branch = Branch::query()->create(['branch_name' => 'Holiday Branch', 'location' => 'Malang', 'is_active' => true]);
    $group = Group::query()->create(['group_name' => 'Holiday Group', 'branch_id' => $branch->branch_id, 'is_active' => true]);

    $tuesdaySchedule = WeeklyTrainingSchedule::query()->create([
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'day_of_week' => 2, // 2026-12-08
        'start_time' => '16:00:00',
        'end_time' => '17:30:00',
        'default_coach_id' => $coach->coach_id,
        'session_title' => 'Tuesday Class',
        'is_active' => true,
    ]);
    $wednesdaySchedule = WeeklyTrainingSchedule::query()->create([
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'day_of_week' => 3, // 2026-12-09
        'start_time' => '16:00:00',
        'end_time' => '17:30:00',
        'default_coach_id' => $coach->coach_id,
        'session_title' => 'Wednesday Class',
        'is_active' => true,
    ]);
    $manualSession = TrainingSession::query()->create([
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'coach_id' => $coach->coach_id,
        'title' => 'Manual Tuesday Session',
        'session_date' => '2026-12-08',
        'start_time' => '18:00:00',
        'end_time' => '19:00:00',
        'status' => SessionStatus::CONFIRMED,
    ]);
    $otherBranch = Branch::query()->create(['branch_name' => 'Other Holiday Branch', 'location' => 'Malang', 'is_active' => true]);
    $otherBranchSession = TrainingSession::query()->create([
        'branch_id' => $otherBranch->branch_id,
        'coach_id' => $coach->coach_id,
        'title' => 'Other Branch Tuesday Session',
        'session_date' => '2026-12-08',
        'start_time' => '18:00:00',
        'end_time' => '19:00:00',
        'status' => SessionStatus::CONFIRMED,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.training-holidays.store'), [
            'holiday_date' => '2026-12-08',
            'branch_id' => $branch->branch_id,
            'name' => 'Local Holiday',
        ])
        ->assertRedirect();

    expect(TrainingHoliday::query()->whereDate('holiday_date', '2026-12-08')->count())->toBe(1);
    expect(TrainingSession::withTrashed()->find($manualSession->training_session_id)?->trashed())->toBeTrue()
        ->and(TrainingSession::query()->find($otherBranchSession->training_session_id))->not->toBeNull();

    $this->post(route('sessions.store'), [
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'coach_id' => $coach->coach_id,
        'title' => 'Blocked Tuesday Session',
        'session_date' => '2026-12-08',
        'start_time' => '17:00',
        'end_time' => '18:00',
        'status' => SessionStatus::CONFIRMED,
        'session_type' => 'regular',
    ])->assertSessionHasErrors('session_date');

    app(GenerateWeeklyTrainingSessions::class)->handle(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-13'));

    expect(TrainingSession::query()->where('weekly_training_schedule_id', $tuesdaySchedule->id)->count())->toBe(0);
    $wedSession = TrainingSession::query()->where('weekly_training_schedule_id', $wednesdaySchedule->id)->firstOrFail();

    $this->actingAs($admin)
        ->put(route('sessions.update', $wedSession), [
            'branch_id' => $branch->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'title' => 'Blocked Holiday Session',
            'session_date' => '2026-12-08',
            'start_time' => '17:00',
            'end_time' => '18:30',
            'status' => SessionStatus::CONFIRMED,
            'session_type' => 'regular',
        ])
        ->assertSessionHasErrors('session_date');

    $this->actingAs($admin)
        ->put(route('sessions.update', $wedSession), [
            'branch_id' => $branch->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'title' => 'Manual Custom Wed Title',
            'session_date' => '2026-12-09',
            'start_time' => '17:00',
            'end_time' => '18:30',
            'status' => SessionStatus::CONFIRMED,
            'session_type' => 'regular',
        ])
        ->assertRedirect(route('sessions.index'));

    $wedSession->refresh();
    expect($wedSession->is_manually_overridden)->toBeTrue()
        ->and($wedSession->title)->toBe('Manual Custom Wed Title');

    app(GenerateWeeklyTrainingSessions::class)->handle(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-13'));
    expect($wedSession->fresh()?->title)->toBe('Manual Custom Wed Title')
        ->and($wedSession->fresh()?->start_time)->toBe('17:00:00');

    $this->actingAs($admin)
        ->post(route('sessions.reset-override', $wedSession))
        ->assertRedirect();

    $wedSession->refresh();
    expect($wedSession->is_manually_overridden)->toBeFalse()
        ->and($wedSession->title)->toBe('Wednesday Class')
        ->and($wedSession->start_time)->toBe('16:00:00');
});

it('defers absent rows on future sessions (JIT), allows editing future metadata, and purges unrecorded absent rows on cancel', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branchA = Branch::query()->create(['branch_name' => 'JIT Branch A', 'location' => 'Malang', 'is_active' => true]);
    $branchB = Branch::query()->create(['branch_name' => 'JIT Branch B', 'location' => 'Batu', 'is_active' => true]);
    $group = Group::query()->create(['group_name' => 'JIT Group', 'branch_id' => $branchA->branch_id, 'is_active' => true]);

    $athleteUser = User::factory()->create(['role' => 'athlete', 'email_verified_at' => now()]);
    Athlete::query()->create([
        'id' => $athleteUser->id,
        'branch_id' => $branchA->branch_id,
        'group_id' => $group->group_id,
        'height_cm' => 165,
        'weight_kg' => 55,
        'geup' => 'GEUP_5',
    ]);

    $this->actingAs($admin)
        ->post(route('sessions.store'), [
            'branch_id' => $branchA->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'title' => 'Future JIT Session',
            'session_date' => '2026-12-10',
            'start_time' => '16:00',
            'end_time' => '17:30',
            'status' => SessionStatus::CONFIRMED,
            'session_type' => 'regular',
        ])
        ->assertRedirect(route('sessions.index'));

    $futureSession = TrainingSession::query()->where('title', 'Future JIT Session')->firstOrFail();
    expect(Attendance::query()->where('training_session_id', $futureSession->training_session_id)->count())->toBe(0);

    $this->actingAs($admin)
        ->get(route('sessions.attendance', $futureSession))
        ->assertOk();
    expect(Attendance::query()->where('training_session_id', $futureSession->training_session_id)->count())->toBe(1);

    // Even with the untouched ABSENT row present, updating branch/group/date still succeeds.
    $this->actingAs($admin)
        ->put(route('sessions.update', $futureSession), [
            'branch_id' => $branchB->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'title' => 'Future JIT Session',
            'session_date' => '2026-12-11',
            'start_time' => '16:00',
            'end_time' => '17:30',
            'status' => SessionStatus::CONFIRMED,
            'session_type' => 'regular',
        ])
        ->assertRedirect(route('sessions.index'));

    expect($futureSession->fresh()?->branch_id)->toBe($branchB->branch_id);

    // Canceling purges untouched ABSENT placeholder rows.
    $this->actingAs($admin)
        ->put(route('sessions.update', $futureSession), [
            'branch_id' => $branchB->branch_id,
            'group_id' => $group->group_id,
            'coach_id' => $coach->coach_id,
            'title' => 'Future JIT Session',
            'session_date' => '2026-12-11',
            'start_time' => '16:00',
            'end_time' => '17:30',
            'status' => SessionStatus::CANCELED,
            'session_type' => 'regular',
        ])
        ->assertRedirect(route('sessions.index'));

    expect(Attendance::query()->where('training_session_id', $futureSession->training_session_id)->count())->toBe(0);
});

it('records QR geofence soft-warnings, custom TTL, and automatic late status on scan', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $coachUser = User::factory()->create(['role' => 'coach', 'email_verified_at' => now()]);
    $coach = Coach::query()->create(['id' => $coachUser->id, 'status' => 'active']);
    $branch = Branch::query()->create([
        'branch_name' => 'Geo Branch',
        'location' => 'Malang',
        'latitude' => -7.9666000,
        'longitude' => 112.6326000,
        'attendance_radius_meters' => 100,
        'is_active' => true,
    ]);
    $group = Group::query()->create(['group_name' => 'Geo Group', 'branch_id' => $branch->branch_id, 'is_active' => true]);
    $athleteUser = User::factory()->create(['role' => 'athlete', 'email_verified_at' => now()]);
    $athlete = Athlete::query()->create([
        'id' => $athleteUser->id,
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'height_cm' => 165,
        'weight_kg' => 55,
        'geup' => 'GEUP_4',
    ]);

    $session = TrainingSession::query()->create([
        'coach_id' => $coach->coach_id,
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'title' => 'Geo Session',
        'session_date' => '2026-12-07',
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
        'status' => SessionStatus::CONFIRMED,
    ]);

    // 09:00 is 60 minutes after 08:00 start_time; with late_after_minutes = 15 it should record LATE.
    $qrResponse = $this->actingAs($admin)->post(route('sessions.attendance-qr.store', $session), [
        'ttl_minutes' => 30,
        'late_after_minutes' => 15,
    ]);
    $qrResponse->assertRedirect();
    $token = $qrResponse->getSession()->get('attendanceQr')['token'];

    $session->refresh();
    expect($session->attendance_closes_at?->diffInMinutes(now(), absolute: true))->toBeLessThanOrEqual(30)
        ->and(data_get($session->metadata, 'attendance_late_after_minutes'))->toBe(15);

    // Scan ~500m north -> allowed (Option B), but flagged as out_of_range + LATE.
    $this->actingAs($athleteUser)
        ->post(route('attendance.scan.store', $token), [
            'latitude' => -7.9616000,
            'longitude' => 112.6326000,
        ])
        ->assertRedirect();

    $attendance = Attendance::query()
        ->where('training_session_id', $session->training_session_id)
        ->where('athlete_id', $athlete->athlete_id)
        ->firstOrFail();

    expect($attendance->status)->toBe(AttendanceStatus::LATE)
        ->and($attendance->location_warning)->toBeTrue()
        ->and($attendance->location_status)->toBe(GeofenceService::STATUS_OUT_OF_RANGE)
        ->and($attendance->distance_meters)->toBeGreaterThan(100);
});

it('confirms championship registrations on free events or payment settlement and excludes NONE medals from achievements', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $branch = Branch::query()->create(['branch_name' => 'Champ Branch', 'location' => 'Malang', 'is_active' => true]);
    $group = Group::query()->create(['group_name' => 'Champ Group', 'branch_id' => $branch->branch_id, 'is_active' => true]);

    $athleteUser = User::factory()->create(['role' => 'athlete', 'email_verified_at' => now()]);
    $athlete = Athlete::query()->create([
        'id' => $athleteUser->id,
        'branch_id' => $branch->branch_id,
        'group_id' => $group->group_id,
        'height_cm' => 170,
        'weight_kg' => 62,
        'geup' => 'GEUP_2',
    ]);

    $freeEvent = Event::query()->create([
        'e_name' => 'Free Sparring Cup',
        'e_date' => '2026-12-20',
        'location' => 'Malang',
        'entry_fee' => 0,
        'max_slots' => 20,
        'status' => 'ONGOING',
    ]);

    $this->actingAs($athleteUser)
        ->post(route('championships.registrations.store'), [
            'athlete_id' => $athlete->athlete_id,
            'event_id' => $freeEvent->event_id,
            'category' => 'KYORUGI',
            'team_contingent' => 'Rhino Fighter',
        ])
        ->assertRedirect();

    $freeReg = EventRegistration::query()->where('event_id', $freeEvent->event_id)->firstOrFail();
    expect($freeReg->status)->toBe('CONFIRMED');

    // NONE medal creates no achievement.
    $this->actingAs($admin)
        ->post(route('championships.registrations.result', $freeReg), ['medal' => 'NONE'])
        ->assertRedirect();
    expect(UserAchievement::query()->where('event_registration_id', $freeReg->evrid)->count())->toBe(0);

    // GOLD creates achievement; updating back to NONE deletes auto-recorded achievement.
    $this->actingAs($admin)
        ->post(route('championships.registrations.result', $freeReg), ['medal' => 'GOLD'])
        ->assertRedirect();
    expect(UserAchievement::query()->where('event_registration_id', $freeReg->evrid)->sole()->medal)->toBe('GOLD');

    $this->actingAs($admin)
        ->post(route('championships.registrations.result', $freeReg), ['medal' => 'NONE'])
        ->assertRedirect();
    expect(UserAchievement::query()->where('event_registration_id', $freeReg->evrid)->count())->toBe(0);

    // Paid event starts PENDING and transitions to CONFIRMED after payment proof approval.
    $paidEvent = Event::query()->create([
        'e_name' => 'Paid National Open',
        'e_date' => '2026-12-21',
        'location' => 'Surabaya',
        'entry_fee' => 250000,
        'max_slots' => 20,
        'status' => 'SCHEDULED',
    ]);

    $this->actingAs($athleteUser)
        ->post(route('championships.registrations.store'), [
            'athlete_id' => $athlete->athlete_id,
            'event_id' => $paidEvent->event_id,
            'category' => 'POOMSAE',
            'team_contingent' => 'Rhino Fighter',
        ])
        ->assertRedirect();

    $paidReg = EventRegistration::query()->where('event_id', $paidEvent->event_id)->firstOrFail();
    $payment = Payment::query()
        ->where('payment_type', 'CHAMPIONSHIP')
        ->where('reference_id', $paidReg->evrid)
        ->firstOrFail();

    expect($paidReg->status)->toBe('PENDING');

    $this->actingAs($athleteUser)->post(route('payments.proof.submit', $payment), [
        'notes' => 'Transfer complete',
        'proof_file' => UploadedFile::fake()->image('champ-receipt.jpg'),
    ])->assertRedirect();

    $this->actingAs($admin)->put(route('payments.proof.review', $payment), [
        'decision' => 'APPROVED',
        'approved_amount' => 250000,
    ])->assertRedirect();

    expect($paidReg->fresh()?->status)->toBe('CONFIRMED');
});
