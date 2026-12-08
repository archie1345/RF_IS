<?php

namespace App\Actions\Attendance;

use App\Models\Attendance;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\GeofenceService;
use App\Services\SessionEligibilityService;
use App\Support\Domain\AttendanceStatus;
use App\Support\Domain\SessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RecordQrAttendance
{
    public function __construct(
        private readonly SessionEligibilityService $eligibility,
        private readonly GeofenceService $geofence,
    ) {}

    public static function resolveRecordedStatus(
        ?string $sessionDate,
        ?string $startTime,
        ?int $lateAfterMinutes,
        CarbonInterface $checkedInAt,
    ): string {
        if ($lateAfterMinutes === null || $lateAfterMinutes <= 0 || blank($sessionDate) || blank($startTime)) {
            return AttendanceStatus::PRESENT;
        }

        $sessionStart = Carbon::parse($sessionDate.' '.substr($startTime, 0, 5), $checkedInAt->getTimezone());
        $lateCutoff = $sessionStart->copy()->addMinutes($lateAfterMinutes);

        return $checkedInAt->gt($lateCutoff)
            ? AttendanceStatus::LATE
            : AttendanceStatus::PRESENT;
    }

    public function handle(User $user, TrainingSession $session, ?float $latitude = null, ?float $longitude = null): array
    {
        $athlete = $user->isAthlete() ? $user->athleteProfile : null;

        if (! $athlete) {
            throw ValidationException::withMessages([
                'attendance' => 'Only athlete accounts can record QR attendance.',
            ]);
        }

        $session->refresh();
        $session->loadMissing('branch');
        $this->validateSession($session);

        $denialReason = $this->eligibility->denialReason($athlete, $session);
        if ($denialReason !== null) {
            throw ValidationException::withMessages(['attendance' => $denialReason]);
        }

        $geofenceResult = $this->geofence->evaluate(
            $session->branch?->latitude !== null ? (float) $session->branch->latitude : null,
            $session->branch?->longitude !== null ? (float) $session->branch->longitude : null,
            $session->branch?->attendance_radius_meters,
            $latitude,
            $longitude,
        );

        $checkedInAt = now();
        $lateAfterMinutes = data_get($session->metadata, 'attendance_late_after_minutes');
        $recordedStatus = self::resolveRecordedStatus(
            optional($session->session_date)->toDateString(),
            $session->start_time ? (string) $session->start_time : null,
            $lateAfterMinutes !== null ? (int) $lateAfterMinutes : null,
            $checkedInAt,
        );

        return DB::transaction(function () use ($athlete, $session, $latitude, $longitude, $geofenceResult, $checkedInAt, $recordedStatus): array {
            $attendance = Attendance::withTrashed()
                ->where('athlete_id', $athlete->athlete_id)
                ->where('training_session_id', $session->training_session_id)
                ->lockForUpdate()
                ->first();

            if (! $attendance) {
                $attendance = Attendance::withTrashed()
                    ->where('athlete_id', $athlete->athlete_id)
                    ->whereNull('training_session_id')
                    ->whereDate('date', $session->session_date)
                    ->lockForUpdate()
                    ->first();
            }

            $alreadyRecorded = $attendance !== null
                && in_array($attendance->status, [AttendanceStatus::PRESENT, AttendanceStatus::LATE], true)
                && $attendance->checked_in_at !== null
                && (int) $attendance->training_session_id === (int) $session->training_session_id;

            $staffLocked = $attendance !== null
                && ! $alreadyRecorded
                && in_array($attendance->status, [AttendanceStatus::EXCUSED, AttendanceStatus::LATE, AttendanceStatus::PRESENT], true);

            if ($staffLocked) {
                throw ValidationException::withMessages([
                    'attendance' => 'Attendance has already been corrected by an authorized staff member.',
                ]);
            }

            if (! $attendance) {
                $attendance = new Attendance;
                $attendance->athlete_id = $athlete->athlete_id;
            }

            if ($attendance->trashed()) {
                $attendance->restore();
                $attendance->refresh();
            }

            if (! $alreadyRecorded) {
                $attendance->training_session_id = $session->training_session_id;
                $attendance->date = $session->session_date;
                $attendance->status = $recordedStatus;
                $attendance->checked_in_at = $checkedInAt;
                $attendance->notes = trim((string) $attendance->notes) !== ''
                    ? $attendance->notes
                    : 'Recorded from QR attendance.';

                if (Schema::hasColumn('athlete_attendance', 'location_warning')) {
                    $attendance->check_in_latitude = $latitude;
                    $attendance->check_in_longitude = $longitude;
                    $attendance->distance_meters = $geofenceResult['distance_meters'];
                    $attendance->location_warning = $geofenceResult['location_warning'];
                    $attendance->location_status = $geofenceResult['location_status'];
                }

                $attendance->save();
            }

            return [$attendance->refresh(), $alreadyRecorded];
        });
    }

    private function validateSession(TrainingSession $session): void
    {
        if ($session->status === SessionStatus::CANCELED) {
            throw ValidationException::withMessages(['attendance' => 'This session has been canceled.']);
        }

        if (! $session->attendance_token_hash || $session->attendance_qr_revoked_at !== null) {
            throw ValidationException::withMessages(['attendance' => 'This QR attendance code is no longer active.']);
        }

        if ($session->attendance_opens_at && now()->lt($session->attendance_opens_at)) {
            throw ValidationException::withMessages(['attendance' => 'Attendance has not opened for this session yet.']);
        }

        if ($session->attendance_closes_at && now()->gt($session->attendance_closes_at)) {
            throw ValidationException::withMessages(['attendance' => 'Attendance is closed for this session.']);
        }
    }
}
