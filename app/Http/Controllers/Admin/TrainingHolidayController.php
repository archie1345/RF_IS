<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingHoliday;
use App\Models\TrainingSession;
use App\Support\ActivityLogger;
use App\Support\Domain\AttendanceStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TrainingHolidayController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'holiday_date' => ['required', 'date'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'branch_id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::parse($validated['holiday_date'])->toDateString();

        [$holiday, $removed] = DB::transaction(function () use ($request, $validated, $date): array {
            $holiday = TrainingHoliday::query()->create([
                'branch_id' => $validated['branch_id'] ?? null,
                'holiday_date' => $date,
                'name' => trim($validated['name']),
                'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
                'is_active' => true,
                'created_by' => $request->user()?->id,
            ]);

            $removed = 0;

            if ($date >= now()->toDateString()) {
                TrainingSession::query()
                    ->whereDate('session_date', $date)
                    ->when(
                        $holiday->branch_id !== null,
                        fn ($query) => $query->where('branch_id', $holiday->branch_id),
                    )
                    ->when($date === now()->toDateString(), fn ($query) => $query->where('start_time', '>', now()->format('H:i:s')))
                    ->get()
                    ->each(function (TrainingSession $session) use (&$removed): void {
                        $hasHistory = $session->attendances()
                            ->where(function ($query): void {
                                $query->where('status', '!=', AttendanceStatus::ABSENT)
                                    ->orWhereNotNull('checked_in_at')
                                    ->orWhere(function ($notesQuery): void {
                                        $notesQuery->whereNotNull('notes')->whereRaw("TRIM(notes) != ''");
                                    });
                            })
                            ->exists();

                        if (! $hasHistory) {
                            $session->delete();
                            $removed++;
                        }
                    });
            }

            return [$holiday, $removed];
        });

        ActivityLogger::log($request, 'training.holiday.created', 'training', 'Created training holiday blackout', $holiday, [
            'holiday_date' => $date,
            'branch_id' => $holiday->branch_id,
            'removed_future_sessions' => $removed,
        ]);

        return back()->with('status', "Hari libur {$holiday->name} berhasil ditambahkan ({$removed} sesi terjadwal dibatalkan).");
    }

    public function destroy(Request $request, TrainingHoliday $trainingHoliday): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        ActivityLogger::log($request, 'training.holiday.deleted', 'training', 'Deleted training holiday blackout', $trainingHoliday, [
            'holiday_date' => optional($trainingHoliday->holiday_date)->toDateString(),
            'branch_id' => $trainingHoliday->branch_id,
        ]);

        $trainingHoliday->delete();

        return back()->with('status', 'Hari libur latihan berhasil dihapus.');
    }
}
