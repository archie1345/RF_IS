<?php

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\GenerateSessionAttendanceQr;
use App\Actions\Attendance\InitializeSessionAttendance;
use App\Actions\Attendance\RevokeSessionAttendanceQr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\GenerateSessionAttendanceQrRequest;
use App\Models\TrainingSession;
use App\Support\ActivityLogger;
use App\Support\Domain\SessionStatus;
use Illuminate\Http\RedirectResponse;

class SessionAttendanceQrController extends Controller
{
    public function __construct(
        private readonly GenerateSessionAttendanceQr $generateQr,
        private readonly RevokeSessionAttendanceQr $revokeQr,
        private readonly InitializeSessionAttendance $initializeAttendance,
    ) {}

    public function store(GenerateSessionAttendanceQrRequest $request, TrainingSession $session): RedirectResponse
    {
        $validated = $request->validated();

        if ((string) $session->status !== SessionStatus::CANCELED) {
            $this->initializeAttendance->handle($session);
        }

        [$session, $token] = $this->generateQr->handle($session, $validated);

        ActivityLogger::log(
            $request,
            'attendance_qr.opened',
            'attendance',
            $session->attendance_closes_at
                ? 'Opened session attendance QR with auto-expiry'
                : 'Opened session attendance QR until manually closed',
            $session,
            [
                'session_id' => $session->training_session_id,
                'ttl_minutes' => $validated['ttl_minutes'] ?? null,
                'late_after_minutes' => $validated['late_after_minutes'] ?? null,
            ],
        );

        return back()
            ->with('attendanceQr', [
                'token' => $token,
                'scan_url' => $this->scanUrl($token),
                'opens_at' => $session->attendance_opens_at?->toIso8601String(),
                'closes_at' => $session->attendance_closes_at?->toIso8601String(),
                'late_after_minutes' => data_get($session->metadata, 'attendance_late_after_minutes'),
                'generated_at' => $session->attendance_qr_generated_at?->toIso8601String(),
            ])
            ->with(
                'attendanceQrStatus',
                $session->attendance_closes_at
                    ? 'QR attendance dibuka dan otomatis tertutup pada '.$session->attendance_closes_at->format('H:i').'.'
                    : 'QR attendance dibuka dan akan tetap aktif sampai ditutup oleh admin atau pelatih.',
            );
    }

    public function destroy(TrainingSession $session): RedirectResponse
    {
        $this->authorize('manageAttendanceQr', $session);

        $session = $this->revokeQr->handle($session);

        ActivityLogger::log(
            request(),
            'attendance_qr.closed',
            'attendance',
            'Closed session attendance QR manually',
            $session,
            ['session_id' => $session->training_session_id],
        );

        return back()->with('attendanceQrStatus', 'QR attendance telah ditutup. Kode sebelumnya tidak dapat digunakan lagi.');
    }

    private function scanUrl(string $token): string
    {
        $relativeUrl = route('attendance.scan.show', $token, false);
        $host = request()->getHost();

        if (app()->environment('local') || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return url($relativeUrl);
        }

        return secure_url($relativeUrl);
    }
}
