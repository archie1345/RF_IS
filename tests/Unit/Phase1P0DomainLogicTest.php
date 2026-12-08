<?php

use App\Actions\Attendance\InitializeSessionAttendance;
use App\Actions\Attendance\RecordQrAttendance;
use App\Actions\Sessions\UpdateSession;
use App\Console\Commands\GenerateMonthlyTuitionBills;
use App\Http\Controllers\Admin\Features\AdminAttendanceReportController;
use App\Models\TrainingHoliday;
use App\Services\GeofenceService;
use App\Support\Domain\AttendanceStatus;
use App\Support\Domain\SessionStatus;
use Illuminate\Support\Carbon;

test('geofence service computes haversine distances and Option B soft flags', function () {
    $service = new GeofenceService;

    expect($service->haversineMeters(-7.9666, 112.6326, -7.9666, 112.6326))->toBe(0);

    $hundredTenMeters = $service->haversineMeters(-7.9666, 112.6326, -7.9656, 112.6326);
    expect($hundredTenMeters)->toBeGreaterThanOrEqual(105)
        ->and($hundredTenMeters)->toBeLessThanOrEqual(115);

    expect($service->evaluate(null, null, 100, -7.9666, 112.6326))->toBe([
        'distance_meters' => null,
        'location_warning' => false,
        'location_status' => GeofenceService::STATUS_BRANCH_UNCONFIGURED,
    ]);

    expect($service->evaluate(-7.9666, 112.6326, 100, null, null))->toBe([
        'distance_meters' => null,
        'location_warning' => true,
        'location_status' => GeofenceService::STATUS_GPS_UNAVAILABLE,
    ]);

    $inRange = $service->evaluate(-7.9666, 112.6326, 150, -7.9660, 112.6326);
    expect($inRange['location_warning'])->toBeFalse()
        ->and($inRange['location_status'])->toBe(GeofenceService::STATUS_IN_RANGE)
        ->and($inRange['distance_meters'])->toBeLessThanOrEqual(150);

    $outOfRange = $service->evaluate(-7.9666, 112.6326, 50, -7.9650, 112.6326);
    expect($outOfRange['location_warning'])->toBeTrue()
        ->and($outOfRange['location_status'])->toBe(GeofenceService::STATUS_OUT_OF_RANGE)
        ->and($outOfRange['distance_meters'])->toBeGreaterThan(50);
});

test('jit attendance pre-initialization only runs on or before today for active sessions', function () {
    $today = Carbon::parse('2026-12-07');

    expect(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::CONFIRMED, Carbon::parse('2026-12-08'), $today))->toBeFalse()
        ->and(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::DRAFT, Carbon::parse('2026-12-07'), $today))->toBeFalse()
        ->and(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::CANCELED, Carbon::parse('2026-12-07'), $today))->toBeFalse()
        ->and(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::CONFIRMED, null, $today))->toBeFalse()
        ->and(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::CONFIRMED, Carbon::parse('2026-12-07'), $today))->toBeTrue()
        ->and(InitializeSessionAttendance::shouldPreInitializeFor(SessionStatus::NEEDS_ASSISTANT, Carbon::parse('2026-12-05'), $today))->toBeTrue();
});

test('session real row activity ignores untouched absent placeholders', function () {
    expect(UpdateSession::hasRealRowActivity(AttendanceStatus::ABSENT, null, null))->toBeFalse()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::ABSENT, null, '   '))->toBeFalse()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::PRESENT, null, null))->toBeTrue()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::LATE, null, null))->toBeTrue()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::EXCUSED, null, null))->toBeTrue()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::ABSENT, '2026-12-07 10:00:00', null))->toBeTrue()
        ->and(UpdateSession::hasRealRowActivity(AttendanceStatus::ABSENT, null, 'Coach note'))->toBeTrue();
});

test('training holiday matcher respects global, branch-specific, and inactive blackout dates', function () {
    $holidays = [
        (object) ['is_active' => true, 'holiday_date' => '2026-12-25', 'branch_id' => null],
        (object) ['is_active' => true, 'holiday_date' => '2026-12-26', 'branch_id' => 7],
        (object) ['is_active' => false, 'holiday_date' => '2026-12-27', 'branch_id' => null],
    ];

    expect(TrainingHoliday::matchesDateAndBranch($holidays, '2026-12-25', 1))->toBeTrue()
        ->and(TrainingHoliday::matchesDateAndBranch($holidays, '2026-12-25', null))->toBeTrue()
        ->and(TrainingHoliday::matchesDateAndBranch($holidays, '2026-12-26', 7))->toBeTrue()
        ->and(TrainingHoliday::matchesDateAndBranch($holidays, '2026-12-26', 8))->toBeFalse()
        ->and(TrainingHoliday::matchesDateAndBranch($holidays, '2026-12-27', 1))->toBeFalse();
});

test('qr attendance resolves present vs late from session start time and threshold', function () {
    $onTime = Carbon::parse('2026-12-07 16:15:00', 'Asia/Jakarta');
    $late = Carbon::parse('2026-12-07 16:15:01', 'Asia/Jakarta');

    expect(RecordQrAttendance::resolveRecordedStatus('2026-12-07', '16:00:00', null, $late))->toBe(AttendanceStatus::PRESENT)
        ->and(RecordQrAttendance::resolveRecordedStatus('2026-12-07', '16:00:00', 0, $late))->toBe(AttendanceStatus::PRESENT)
        ->and(RecordQrAttendance::resolveRecordedStatus('2026-12-07', '16:00:00', 15, $onTime))->toBe(AttendanceStatus::PRESENT)
        ->and(RecordQrAttendance::resolveRecordedStatus('2026-12-07', '16:00:00', 15, $late))->toBe(AttendanceStatus::LATE);
});

test('monthly tuition scheduler supports catch-up after missed window and clamps month days', function () {
    $before = Carbon::parse('2026-10-01 01:09:00', 'Asia/Jakarta');
    $catchup = Carbon::parse('2026-10-01 03:20:00', 'Asia/Jakarta');
    $exactMinute = Carbon::parse('2026-10-01 01:10:00', 'Asia/Jakarta');
    $febClamped = Carbon::parse('2026-02-28 02:00:00', 'Asia/Jakarta');

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(false, 1, '01:10:00', null, $catchup))->toBe([
        'should_run' => false,
        'reason' => 'Monthly tuition generation is disabled.',
    ]);

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(true, 1, '01:10:00', null, $before))->toBe([
        'should_run' => false,
        'reason' => 'Monthly tuition generation is scheduled for day 1 at 01:10.',
    ]);

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(true, 1, '01:10:00', null, $catchup))->toBe([
        'should_run' => true,
        'reason' => 'due',
    ]);

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(true, 1, '01:10:00', '2026-10', $catchup))->toBe([
        'should_run' => false,
        'reason' => 'Monthly tuition generation for 2026-10 has already completed.',
    ]);

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(true, 1, '01:10:00', '2026-10', $exactMinute))->toBe([
        'should_run' => true,
        'reason' => 'due',
    ]);

    expect(GenerateMonthlyTuitionBills::shouldRunScheduledGeneration(true, 31, '01:10:00', null, $febClamped))->toBe([
        'should_run' => true,
        'reason' => 'due',
    ]);
});

test('attendance report skips unrecorded future absent placeholders while counting past or recorded entries', function () {
    expect(AdminAttendanceReportController::shouldCountAthleteRecord('2026-12-09', AttendanceStatus::ABSENT, null, '2026-12-08'))->toBeFalse()
        ->and(AdminAttendanceReportController::shouldCountAthleteRecord('2026-12-09', AttendanceStatus::PRESENT, '2026-12-09 16:00:00', '2026-12-08'))->toBeTrue()
        ->and(AdminAttendanceReportController::shouldCountAthleteRecord('2026-12-09', AttendanceStatus::EXCUSED, null, '2026-12-08'))->toBeTrue()
        ->and(AdminAttendanceReportController::shouldCountAthleteRecord('2026-12-08', AttendanceStatus::ABSENT, null, '2026-12-08'))->toBeTrue()
        ->and(AdminAttendanceReportController::shouldCountAthleteRecord('2026-12-07', AttendanceStatus::ABSENT, null, '2026-12-08'))->toBeTrue();
});
