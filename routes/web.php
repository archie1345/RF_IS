<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminAccountLifecycleController;
use App\Http\Controllers\Admin\AdminAccountProfileController;
use App\Http\Controllers\Admin\AdminAccountsPageController;
use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\BillingSettingsController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\ClassGroupController;
use App\Http\Controllers\Admin\Features\AdminAttendanceReportController;
use App\Http\Controllers\Admin\Features\AdminDailyScheduleController;
use App\Http\Controllers\Admin\Features\AdminEventHistoryController;
use App\Http\Controllers\Admin\Features\AdminMemberDirectoryController;
use App\Http\Controllers\Admin\InvoiceTemplateController;
use App\Http\Controllers\Admin\TrainingGroupController;
use App\Http\Controllers\Admin\TrainingHolidayController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\QrAttendanceScanController;
use App\Http\Controllers\Attendance\SessionAttendanceQrController;
use App\Http\Controllers\Championships\ChampionshipController;
use App\Http\Controllers\Championships\ChampionshipIndexPageController;
use App\Http\Controllers\Championships\ChampionshipPaymentSettlementController;
use App\Http\Controllers\Championships\ChampionshipPhotoArchiveExportController;
use App\Http\Controllers\Championships\ChampionshipRosterExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Payments\PaymentController;
use App\Http\Controllers\Payments\PaymentCsvExportController;
use App\Http\Controllers\Payments\PaymentIndexPageController;
use App\Http\Controllers\Payments\PaymentProofFileController;
use App\Http\Controllers\Payments\PaymentQrisChargeController;
use App\Http\Controllers\Payments\QrisPaymentPageController;
use App\Http\Controllers\Profiles\CoachProfileController;
use App\Http\Controllers\Profiles\ProfileAchievementController;
use App\Http\Controllers\Profiles\ProfileCertificationController;
use App\Http\Controllers\Profiles\SelfAchievementController;
use App\Http\Controllers\Profiles\UserDirectoryController;
use App\Http\Controllers\Profiles\UserFileDownloadController;
use App\Http\Controllers\Profiles\UserProfileController;
use App\Http\Controllers\Training\TrainingClassController;
use App\Http\Controllers\Training\TrainingLocationController;
use App\Http\Controllers\Training\TrainingSessionController;
use App\Http\Controllers\Training\WeeklyScheduleController;
use App\Http\Controllers\Training\WeeklySchedulePageController;
use App\Services\PublicContactSettings;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'publicAdminWhatsapp' => app(PublicContactSettings::class)->getAdminPhoneNumber(),
    ]);
})->name('home');

Route::get('/locale/{locale}', function (string $locale) {
    if (! in_array($locale, ['en', 'id'])) {
        abort(400);
    }

    session()->put('locale', $locale);

    return redirect()->back();
})->name('locale.switch');

Route::middleware(['auth', 'account.active', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('training-schedule', WeeklySchedulePageController::class)->name('training-schedule.index');
    Route::middleware('role:admin,coach')->group(function (): void {
        Route::post('training-schedules', [WeeklyScheduleController::class, 'store'])->name('training-schedules.store');
        Route::put('training-schedules/{schedule}', [WeeklyScheduleController::class, 'update'])->name('training-schedules.update');
        Route::delete('training-schedules/{schedule}', [WeeklyScheduleController::class, 'destroy'])->name('training-schedules.destroy');
    });

    Route::middleware('role:admin,coach')->group(function (): void {
        Route::get('sessions', [TrainingSessionController::class, 'index'])->name('sessions.index');
        Route::post('sessions', [TrainingSessionController::class, 'store'])->name('sessions.store');
        Route::put('sessions/{session}', [TrainingSessionController::class, 'update'])->name('sessions.update');
        Route::delete('sessions/{session}', [TrainingSessionController::class, 'destroy'])->name('sessions.destroy');
        Route::post('sessions/{session}/reset-override', [TrainingSessionController::class, 'resetOverride'])->name('sessions.reset-override');
        Route::get('sessions/{session}/attendance', [TrainingSessionController::class, 'attendanceSheet'])->name('sessions.attendance');
        Route::post('sessions/{session}/attendance-qr', [SessionAttendanceQrController::class, 'store'])->name('sessions.attendance-qr.store');
        Route::delete('sessions/{session}/attendance-qr', [SessionAttendanceQrController::class, 'destroy'])->name('sessions.attendance-qr.destroy');
        Route::post('sessions/{session}/coach-attendance', [TrainingSessionController::class, 'addCoachAttendance'])->name('sessions.coach-attendance.store');
        Route::put('sessions/coach-attendance/{coachAttendance}', [TrainingSessionController::class, 'updateCoachAttendance'])->name('sessions.coach-attendance.update');
        Route::delete('sessions/coach-attendance/{coachAttendance}', [TrainingSessionController::class, 'destroyCoachAttendance'])->name('sessions.coach-attendance.destroy');
    });
    Route::post('sessions/{session}/join', [TrainingSessionController::class, 'join'])
        ->middleware('role:coach')
        ->name('sessions.join');

    Route::get('achievements', [SelfAchievementController::class, 'index'])->name('achievements.index');
    Route::post('achievements', [SelfAchievementController::class, 'storeAchievement'])->name('achievements.store');
    Route::put('achievements/{achievement}', [SelfAchievementController::class, 'updateAchievement'])->name('achievements.update');
    Route::delete('achievements/{achievement}', [SelfAchievementController::class, 'destroyAchievement'])->name('achievements.destroy');

    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::middleware('role:admin')->group(function (): void {
        Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    Route::middleware(['role:athlete', 'throttle:qr-scan'])->group(function (): void {
        Route::get('attendance/scan/{token}', [QrAttendanceScanController::class, 'show'])->name('attendance.scan.show');
        Route::post('attendance/scan/{token}', [QrAttendanceScanController::class, 'store'])->name('attendance.scan.store');
    });

    Route::get('user-files/{userFile}/download', UserFileDownloadController::class)->name('user-files.download');

    Route::prefix('users')->group(function (): void {
        Route::get('{user}', [UserProfileController::class, 'show'])->name('users.show');
        Route::patch('{user}/account', [UserProfileController::class, 'updateAccount'])->name('users.account.update');
        Route::post('{user}/profile', [UserProfileController::class, 'updateAccountProfile'])->name('users.profile.update');
        Route::put('{user}/athlete-profile', [UserProfileController::class, 'updateAthleteProfile'])->name('users.athlete-profile.update');
        Route::put('{user}/coach-profile', [CoachProfileController::class, 'update'])->name('users.coach-profile.update');
        Route::post('{user}/certifications', [ProfileCertificationController::class, 'store'])->name('users.certifications.store');
        Route::put('{user}/certifications/{certification}', [ProfileCertificationController::class, 'update'])->name('users.certifications.update');
        Route::delete('{user}/certifications/{certification}', [ProfileCertificationController::class, 'destroy'])->name('users.certifications.destroy');
        Route::post('{user}/achievements', [ProfileAchievementController::class, 'store'])->name('users.achievements.store');
        Route::put('{user}/achievements/{achievement}', [ProfileAchievementController::class, 'update'])->name('users.achievements.update');
        Route::delete('{user}/achievements/{achievement}', [ProfileAchievementController::class, 'destroy'])->name('users.achievements.destroy');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::prefix('users')->controller(UserDirectoryController::class)->group(function (): void {
            Route::get('/', 'index')->name('users.index');
        });

        Route::prefix('athlete')->controller(UserDirectoryController::class)->group(function (): void {
            Route::get('user/{user}', 'showByUser')->name('users.athlete-record.show');
            Route::put('user/{user}', 'upsertByUser')->name('users.athlete-record.update');
        });
    });

    Route::prefix('championships')->name('championships.')->group(function (): void {
        Route::get('/', ChampionshipIndexPageController::class)->name('index');
        Route::get('{event}', [ChampionshipController::class, 'show'])->name('show');

        Route::middleware('role:admin')->group(function (): void {
            Route::post('events', [ChampionshipController::class, 'storeEvent'])->name('events.store');
            Route::put('events/{event}', [ChampionshipController::class, 'updateEvent'])->name('events.update');
            Route::delete('events/{event}', [ChampionshipController::class, 'destroyEvent'])->name('events.destroy');
            Route::post('payments/{payment}/settle', ChampionshipPaymentSettlementController::class)->name('payments.settle');
            Route::get('{event}/photos', ChampionshipPhotoArchiveExportController::class)->name('photos');
        });

        Route::middleware('role:admin,athlete')->group(function (): void {
            Route::post('registrations', [ChampionshipController::class, 'storeRegistration'])->name('registrations.store');
        });

        Route::put('registrations/{registration}', [ChampionshipController::class, 'updateRegistration'])
            ->middleware('role:admin,coach,athlete')
            ->name('registrations.update');

        Route::middleware('role:admin,coach')->group(function (): void {
            Route::get('{event}/export', ChampionshipRosterExportController::class)->name('export');
            Route::delete('registrations/{registration}', [ChampionshipController::class, 'destroyRegistration'])->name('registrations.destroy');
            Route::post('{event}/coaches', [ChampionshipController::class, 'storeCoachRegistration'])->name('coaches.store');
            Route::delete('coaches/{coachRegistration}', [ChampionshipController::class, 'destroyCoachRegistration'])->name('coaches.destroy');
            Route::post('registrations/{registration}/result', [ChampionshipController::class, 'recordResult'])->name('registrations.result');
        });
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin,coach')->group(function (): void {
        Route::get('classes', [TrainingClassController::class, 'index'])->name('classes');
        Route::post('groups', [ClassGroupController::class, 'store'])->name('groups.store');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', AdminAccountsPageController::class)->name('index');
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('attendance', [AdminAttendanceReportController::class, 'athletes'])->name('attendance');
        Route::get('attendance/export', [AdminAttendanceReportController::class, 'exportAthletes'])->name('attendance.export');
        Route::get('instructor-attendance', [AdminAttendanceReportController::class, 'coaches'])->name('instructor-attendance');
        Route::post('instructor-attendance/manual', [AdminAttendanceReportController::class, 'storeCoachAttendance'])->name('instructor-attendance.manual');
        Route::get('instructor-attendance/export', [AdminAttendanceReportController::class, 'exportCoaches'])->name('instructor-attendance.export');
        Route::redirect('payments', '/payments')->name('payments');
        Route::redirect('finance-income', '/payments')->name('finance-income');
        Route::redirect('finance-output', '/payments')->name('finance-output');
        Route::redirect('monthly-dues', '/admin/billing-settings')->name('monthly-dues');

        Route::get('billing-settings', [BillingSettingsController::class, 'index'])->name('billing-settings.index');
        Route::patch('billing-settings/schedule', [BillingSettingsController::class, 'updateSchedule'])->name('billing-settings.schedule.update');
        Route::post('billing-settings/generate-monthly', [BillingSettingsController::class, 'generateMonthly'])->name('billing-settings.monthly.generate');
        Route::post('billing-rules', [BillingSettingsController::class, 'storeRule'])->name('billing-rules.store');
        Route::put('billing-rules/{billingRule}', [BillingSettingsController::class, 'updateRule'])->name('billing-rules.update');
        Route::delete('billing-rules/{billingRule}', [BillingSettingsController::class, 'destroyRule'])->name('billing-rules.destroy');
        Route::post('billing-rules/{billingRule}/generate', [BillingSettingsController::class, 'generateOneTime'])->name('billing-rules.generate');

        Route::get('members', [AdminMemberDirectoryController::class, 'members'])->name('members');
        Route::get('instructors', [AdminMemberDirectoryController::class, 'instructors'])->name('instructors');
        Route::redirect('events', '/championships')->name('events');
        Route::get('events/history', [AdminEventHistoryController::class, 'history'])->name('events.history');
        Route::redirect('events/schedule', '/championships')->name('events.schedule');
        Route::get('locations', [TrainingLocationController::class, 'index'])->name('locations');
        Route::get('groups', [TrainingGroupController::class, 'index'])->name('groups');
        Route::post('training-groups', [TrainingGroupController::class, 'store'])->name('training-groups.store');
        Route::put('training-groups/{trainingGroup}', [TrainingGroupController::class, 'update'])->name('training-groups.update');
        Route::delete('training-groups/{trainingGroup}', [TrainingGroupController::class, 'destroy'])->name('training-groups.destroy');
        Route::redirect('schedules', '/training-schedule')->name('schedules');
        Route::post('schedules', [WeeklyScheduleController::class, 'store'])->name('schedules.store');
        Route::post('schedules/generate-week', [WeeklyScheduleController::class, 'generate'])->name('schedules.generate-week');
        Route::post('training-holidays', [TrainingHolidayController::class, 'store'])->name('training-holidays.store');
        Route::delete('training-holidays/{trainingHoliday}', [TrainingHolidayController::class, 'destroy'])->name('training-holidays.destroy');
        Route::get('daily-schedules', [AdminDailyScheduleController::class, 'daily'])->name('daily-schedules');
        Route::redirect('periodic-stats', '/admin/dashboard')->name('periodic-stats');
        Route::get('activity-logs', [AdminActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('invoice-template', [InvoiceTemplateController::class, 'update'])->name('invoice-template.update');

        Route::post('accounts', [AdminAccountController::class, 'store'])->name('accounts.store');
        Route::put('accounts/{user}', [AdminAccountController::class, 'update'])->name('accounts.update');
        Route::get('accounts/{user}', [AdminAccountProfileController::class, 'show'])->name('accounts.show');
        Route::post('accounts/{user}/profile', [AdminAccountProfileController::class, 'updateAccountProfile'])->name('accounts.profile.update');
        Route::post('accounts/{user}/invitation', [AdminAccountLifecycleController::class, 'resendInvitation'])->name('accounts.invitation.resend');
        Route::delete('accounts/{user}', [AdminAccountLifecycleController::class, 'destroy'])->name('accounts.destroy');
        Route::put('accounts/{id}/restore', [AdminAccountLifecycleController::class, 'restore'])->name('accounts.restore');
        Route::delete('accounts/{id}/hard-delete', [AdminAccountLifecycleController::class, 'forceDelete'])->name('accounts.force-delete');

        Route::controller(BranchController::class)->group(function (): void {
            Route::post('branches', 'store')->name('branches.store');
            Route::put('branches/{branch}', 'update')->name('branches.update');
            Route::delete('branches/{branch}', 'destroy')->name('branches.destroy');
        });

        Route::put('groups/{group}', [ClassGroupController::class, 'update'])->name('groups.update');
        Route::delete('groups/{group}', [ClassGroupController::class, 'destroy'])->name('groups.destroy');
    });

    Route::prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/', PaymentIndexPageController::class)->name('index');
        Route::get('qris', QrisPaymentPageController::class)->name('qris');
        Route::get('{payment}/qris', PaymentQrisChargeController::class)->name('qris.show');
        Route::post('{payment}/proof', [PaymentController::class, 'submitProof'])
            ->middleware('role:athlete')
            ->name('proof.submit');
        Route::get('{payment}/proof-file', [PaymentProofFileController::class, 'payment'])->name('proof.download');
        Route::get('transactions/{paymentTransaction}/proof-file', [PaymentProofFileController::class, 'transaction'])
            ->name('transactions.proof.download');
        Route::get('{payment}/export', [PaymentController::class, 'exportInvoice'])->name('export');

        Route::middleware('role:admin')->group(function (): void {
            Route::get('export', PaymentCsvExportController::class)->name('export.csv');
            Route::post('/', [PaymentController::class, 'store'])->name('store');
            Route::put('{payment}', [PaymentController::class, 'update'])->name('update');
            Route::delete('{payment}', [PaymentController::class, 'destroy'])->name('destroy');
            Route::post('{payment}/transactions', [PaymentController::class, 'recordPayment'])->name('transactions.store');
            Route::put('{payment}/status', [PaymentController::class, 'updateStatus'])->name('status.update');
            Route::put('{payment}/proof-review', [PaymentController::class, 'reviewProof'])->name('proof.review');
        });
    });

    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance/coach-sessions/{session}/attend', [AttendanceController::class, 'attendAsCoach'])
        ->middleware('role:coach')
        ->name('attendance.coach-attend');
    Route::middleware('role:admin,coach')->group(function (): void {
        Route::post('attendance/manual', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('attendance/bulk-update', [AttendanceController::class, 'bulkUpdate'])->name('attendance.bulk-update');
        Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
