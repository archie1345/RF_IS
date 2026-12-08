<?php

namespace App\Actions\Attendance;

use App\Models\TrainingSession;
use App\Services\AttendanceQrTokenService;
use Illuminate\Support\Facades\DB;

class GenerateSessionAttendanceQr
{
    public function __construct(private readonly AttendanceQrTokenService $tokens) {}

    public function handle(TrainingSession $session, array $validated = []): array
    {
        $token = $this->tokens->generateToken();
        $ttlMinutes = ! empty($validated['ttl_minutes']) ? (int) $validated['ttl_minutes'] : null;
        $lateAfterMinutes = ! empty($validated['late_after_minutes']) ? (int) $validated['late_after_minutes'] : null;
        $opensAt = now();
        $closesAt = $ttlMinutes !== null ? $opensAt->copy()->addMinutes($ttlMinutes) : null;

        $session = DB::transaction(function () use ($session, $token, $opensAt, $closesAt, $lateAfterMinutes): TrainingSession {
            $metadata = is_array($session->metadata) ? $session->metadata : [];
            $metadata['attendance_late_after_minutes'] = $lateAfterMinutes;

            $session->update([
                'attendance_token_hash' => $this->tokens->hashToken($token),
                'attendance_qr_token' => $token,
                'attendance_opens_at' => $opensAt,
                'attendance_closes_at' => $closesAt,
                'attendance_qr_generated_at' => $opensAt,
                'attendance_qr_revoked_at' => null,
                'metadata' => $metadata,
            ]);

            return $session->refresh();
        });

        return [$session, $token];
    }
}
