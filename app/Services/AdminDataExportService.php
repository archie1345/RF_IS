<?php

namespace App\Services;

use App\Exports\CombinedSpreadsheetExport;
use App\Exports\QueryDatasetSheetExport;
use App\Models\Athlete;
use App\Models\Attendance;
use App\Models\CoachAttendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Payment;
use App\Models\TrainingSession;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AdminDataExportService
{
    /** @return array<int, string> */
    public function datasetKeys(): array
    {
        return array_keys($this->definitions());
    }

    /** @return array<int, array<string, mixed>> */
    public function catalog(): array
    {
        return collect($this->definitions())
            ->map(function (array $definition, string $key): array {
                return [
                    'key' => $key,
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'fields' => collect($definition['fields'])
                        ->map(fn (array $field, string $fieldKey): array => [
                            'key' => $fieldKey,
                            'label' => $field['label'],
                        ])
                        ->values()
                        ->all(),
                    'statusOptions' => $definition['status_options'] ?? [],
                    'roleOptions' => $definition['role_options'] ?? [],
                    'supportsDateRange' => (bool) ($definition['date_column'] ?? false),
                    'supportsDeleted' => (bool) ($definition['supports_deleted'] ?? false),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $selectedFields
     * @param  array<string, mixed>  $filters
     */
    public function makeExport(string $dataset, array $selectedFields, array $filters): QueryDatasetSheetExport
    {
        $definition = $this->definitions()[$dataset] ?? null;

        if (! $definition) {
            throw ValidationException::withMessages(['dataset' => 'The selected export dataset is not supported.']);
        }

        $fields = $definition['fields'];
        $selected = collect($selectedFields)
            ->map(fn (mixed $field): string => trim((string) $field))
            ->filter(fn (string $field): bool => array_key_exists($field, $fields))
            ->unique()
            ->values();

        if ($selected->isEmpty()) {
            throw ValidationException::withMessages(['fields' => 'Select at least one valid column to export.']);
        }

        /** @var Builder $query */
        $query = ($definition['query'])($filters);
        $headings = $selected->map(fn (string $field): string => $fields[$field]['label'])->all();
        $mapper = function (mixed $record) use ($selected, $fields): array {
            return $selected
                ->map(fn (string $field): mixed => $this->normalizeCell(($fields[$field]['value'])($record)))
                ->all();
        };

        return new QueryDatasetSheetExport($query, $headings, $mapper, $definition['sheet']);
    }

    public function filename(string $dataset): string
    {
        $definition = $this->definitions()[$dataset] ?? null;
        $prefix = $definition['filename'] ?? 'selected_data';

        return $prefix.'_'.now()->format('Ymd_His').'.xlsx';
    }

    /** @return array<string, array<string, mixed>> */
    private function definitions(): array
    {
        $accountStatuses = [
            ['value' => User::ACCOUNT_STATUS_ACTIVE, 'label' => 'Active'],
            ['value' => User::ACCOUNT_STATUS_INVITED, 'label' => 'Invited'],
            ['value' => User::ACCOUNT_STATUS_SUSPENDED, 'label' => 'Not active'],
        ];
        $roleOptions = [
            ['value' => 'admin', 'label' => 'Admin'],
            ['value' => 'coach', 'label' => 'Coach'],
            ['value' => 'athlete', 'label' => 'Athlete'],
        ];

        return [
            'accounts' => [
                'label' => 'Accounts',
                'description' => 'Account identity, roles, lifecycle status, branch context, and timestamps.',
                'sheet' => 'Accounts',
                'filename' => 'accounts',
                'status_options' => $accountStatuses,
                'role_options' => $roleOptions,
                'date_column' => 'created_at',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->accountsQuery($filters),
                'fields' => [
                    'name' => ['label' => 'Name', 'value' => fn (User $user): string => (string) $user->name],
                    'email' => ['label' => 'Email', 'value' => fn (User $user): string => (string) $user->email],
                    'phone' => ['label' => 'Phone', 'value' => fn (User $user): string => (string) ($user->phone ?? '')],
                    'gender' => ['label' => 'Gender', 'value' => fn (User $user): string => (string) ($user->gender ?? '')],
                    'birthday' => ['label' => 'Birthday', 'value' => fn (User $user): mixed => $user->bday],
                    'nik' => ['label' => 'NIK', 'value' => fn (User $user): string => (string) ($user->profile?->displayNik() ?? '')],
                    'roles' => ['label' => 'Roles', 'value' => fn (User $user): string => implode(', ', $user->assignedRoles())],
                    'status' => ['label' => 'Account Status', 'value' => fn (User $user): string => $this->accountStatusLabel($user->account_status)],
                    'branch_name' => ['label' => 'Branch', 'value' => fn (User $user): string => $this->accountBranch($user)],
                    'deleted_at' => ['label' => 'Deleted At', 'value' => fn (User $user): mixed => $user->deleted_at],
                    'created_at' => ['label' => 'Created At', 'value' => fn (User $user): mixed => $user->created_at],
                    'updated_at' => ['label' => 'Updated At', 'value' => fn (User $user): mixed => $user->updated_at],
                ],
            ],
            'athletes' => [
                'label' => 'Athletes',
                'description' => 'Athlete profile, account, guardian contact, group, branch, and membership data.',
                'sheet' => 'Athletes',
                'filename' => 'athletes',
                'status_options' => $accountStatuses,
                'date_column' => 'joined_at',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->athletesQuery($filters),
                'fields' => [
                    'member_number' => ['label' => 'Member Number', 'value' => fn (Athlete $athlete): string => (string) ($athlete->member_number ?? '')],
                    'athlete_name' => ['label' => 'Athlete Name', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->name ?? '')],
                    'email' => ['label' => 'Email', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->email ?? '')],
                    'phone' => ['label' => 'Phone', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->phone ?? '')],
                    'gender' => ['label' => 'Gender', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->gender ?? '')],
                    'birthday' => ['label' => 'Birthday', 'value' => fn (Athlete $athlete): mixed => $athlete->user?->bday],
                    'nik' => ['label' => 'NIK', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->profile?->displayNik() ?? '')],
                    'account_status' => ['label' => 'Account Status', 'value' => fn (Athlete $athlete): string => $this->accountStatusLabel($athlete->user?->account_status)],
                    'branch_name' => ['label' => 'Branch', 'value' => fn (Athlete $athlete): string => (string) ($athlete->branch?->branch_name ?? '')],
                    'group_name' => ['label' => 'Group', 'value' => fn (Athlete $athlete): string => (string) ($athlete->group?->group_name ?? '')],
                    'guardian_name' => ['label' => 'Parent / Guardian', 'value' => fn (Athlete $athlete): string => (string) ($athlete->guardian_name ?? '')],
                    'guardian_phone' => ['label' => 'Guardian Phone', 'value' => fn (Athlete $athlete): string => (string) ($athlete->guardian_phone ?? '')],
                    'guardian_relation' => ['label' => 'Guardian Relation', 'value' => fn (Athlete $athlete): string => (string) ($athlete->guardian_relation ?? '')],
                    'geup' => ['label' => 'Belt / Geup', 'value' => fn (Athlete $athlete): string => (string) ($athlete->geup ?? '')],
                    'height_cm' => ['label' => 'Height (cm)', 'value' => fn (Athlete $athlete): float => (float) ($athlete->height_cm ?? 0)],
                    'weight_kg' => ['label' => 'Weight (kg)', 'value' => fn (Athlete $athlete): float => (float) ($athlete->weight_kg ?? 0)],
                    'school_origin' => ['label' => 'School Origin', 'value' => fn (Athlete $athlete): string => (string) ($athlete->school_origin ?? '')],
                    'address' => ['label' => 'Address', 'value' => fn (Athlete $athlete): string => (string) ($athlete->user?->profile?->address ?? '')],
                    'joined_at' => ['label' => 'Joined At', 'value' => fn (Athlete $athlete): mixed => $athlete->joined_at],
                    'deleted_at' => ['label' => 'Deleted At', 'value' => fn (Athlete $athlete): mixed => $athlete->deleted_at],
                ],
            ],
            'payments' => [
                'label' => 'Payments and Payroll',
                'description' => 'Invoices, member payments, payroll calculations, balances, and proof status.',
                'sheet' => 'Payments',
                'filename' => 'payments_and_payroll',
                'status_options' => [
                    ['value' => 'PENDING', 'label' => 'Pending'],
                    ['value' => 'COMPLETED', 'label' => 'Completed'],
                    ['value' => 'FAILED', 'label' => 'Failed'],
                    ['value' => 'REFUNDED', 'label' => 'Refunded'],
                ],
                'date_column' => 'payment_date',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->paymentsQuery($filters),
                'fields' => [
                    'member_number' => ['label' => 'Member Number', 'value' => fn (Payment $payment): string => (string) ($payment->athlete?->member_number ?? '')],
                    'athlete_name' => ['label' => 'Athlete Name', 'value' => fn (Payment $payment): string => (string) ($payment->athlete?->user?->name ?? '')],
                    'invoice_number' => ['label' => 'Invoice Number', 'value' => fn (Payment $payment): string => (string) $payment->invoice_number],
                    'bill_kind' => ['label' => 'Record Type', 'value' => fn (Payment $payment): string => (string) $payment->bill_kind],
                    'recipient' => ['label' => 'Recipient', 'value' => fn (Payment $payment): string => $this->paymentRecipient($payment)],
                    'payment_type' => ['label' => 'Payment Type', 'value' => fn (Payment $payment): string => (string) $payment->payment_type],
                    'payment_date' => ['label' => 'Issue / Payment Date', 'value' => fn (Payment $payment): mixed => $payment->payment_date],
                    'due_date' => ['label' => 'Due Date', 'value' => fn (Payment $payment): mixed => $payment->due_date],
                    'collection_method' => ['label' => 'Collection Method', 'value' => fn (Payment $payment): string => (string) ($payment->collection_method ?? '')],
                    'total_amount' => ['label' => 'Total Amount', 'value' => fn (Payment $payment): float => (float) ($payment->total_amount ?? $payment->amount ?? 0)],
                    'paid_amount' => ['label' => 'Paid Amount', 'value' => fn (Payment $payment): float => (float) ($payment->paid_amount ?? 0)],
                    'remaining_amount' => ['label' => 'Remaining Amount', 'value' => fn (Payment $payment): float => (float) ($payment->remaining_amount ?? 0)],
                    'status' => ['label' => 'Status', 'value' => fn (Payment $payment): string => (string) $payment->status],
                    'proof_status' => ['label' => 'Proof Status', 'value' => fn (Payment $payment): string => (string) ($payment->proof_status ?? '')],
                    'payroll_period' => ['label' => 'Payroll Period', 'value' => fn (Payment $payment): mixed => $payment->payroll_period],
                    'payroll_basis' => ['label' => 'Payroll Basis', 'value' => fn (Payment $payment): string => (string) ($payment->payroll_basis_type ?? '')],
                    'payroll_units' => ['label' => 'Payroll Units', 'value' => fn (Payment $payment): float => (float) ($payment->payroll_units ?? 0)],
                    'payroll_rate' => ['label' => 'Payroll Rate', 'value' => fn (Payment $payment): float => (float) ($payment->payroll_rate ?? 0)],
                    'payroll_bonus' => ['label' => 'Payroll Bonus', 'value' => fn (Payment $payment): float => (float) ($payment->payroll_bonus_amount ?? 0)],
                    'notes' => ['label' => 'Notes', 'value' => fn (Payment $payment): string => (string) ($payment->notes ?? '')],
                    'created_at' => ['label' => 'Created At', 'value' => fn (Payment $payment): mixed => $payment->created_at],
                ],
            ],
            'athlete_attendance' => [
                'label' => 'Athlete Attendance',
                'description' => 'Athlete attendance status, session, check-in time, notes, and follow-up owner.',
                'sheet' => 'Athlete Attendance',
                'filename' => 'athlete_attendance',
                'status_options' => [
                    ['value' => 'PRESENT', 'label' => 'Present'],
                    ['value' => 'LATE', 'label' => 'Late'],
                    ['value' => 'EXCUSED', 'label' => 'Excused'],
                    ['value' => 'ABSENT', 'label' => 'Absent'],
                ],
                'date_column' => 'date',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->athleteAttendanceQuery($filters),
                'fields' => [
                    'date' => ['label' => 'Date', 'value' => fn (Attendance $attendance): mixed => $attendance->date],
                    'athlete_name' => ['label' => 'Athlete Name', 'value' => fn (Attendance $attendance): string => (string) ($attendance->athlete?->user?->name ?? '')],
                    'member_number' => ['label' => 'Member Number', 'value' => fn (Attendance $attendance): string => (string) ($attendance->athlete?->member_number ?? '')],
                    'session' => ['label' => 'Session', 'value' => fn (Attendance $attendance): string => (string) ($attendance->trainingSession?->title ?? '')],
                    'session_type' => ['label' => 'Session Type', 'value' => fn (Attendance $attendance): string => (string) ($attendance->trainingSession?->session_type ?? '')],
                    'status' => ['label' => 'Attendance Status', 'value' => fn (Attendance $attendance): string => (string) $attendance->status],
                    'checked_in_at' => ['label' => 'Checked In At', 'value' => fn (Attendance $attendance): mixed => $attendance->checked_in_at],
                    'notes' => ['label' => 'Notes', 'value' => fn (Attendance $attendance): string => (string) ($attendance->notes ?? '')],
                    'follow_up_owner' => ['label' => 'Follow-up Owner', 'value' => fn (Attendance $attendance): string => (string) ($attendance->follow_up_owner ?? '')],
                ],
            ],
            'coach_attendance' => [
                'label' => 'Coach Attendance',
                'description' => 'Coach teaching attendance linked to training sessions and payroll source data.',
                'sheet' => 'Coach Attendance',
                'filename' => 'coach_attendance',
                'status_options' => [
                    ['value' => 'TEACH', 'label' => 'Teaching'],
                    ['value' => 'NOT_TEACH', 'label' => 'Not teaching'],
                ],
                'date_column' => 'checked_at',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->coachAttendanceQuery($filters),
                'fields' => [
                    'session_date' => ['label' => 'Session Date', 'value' => fn (CoachAttendance $attendance): mixed => $attendance->trainingSession?->session_date],
                    'coach' => ['label' => 'Coach', 'value' => fn (CoachAttendance $attendance): string => (string) ($attendance->coach?->user?->name ?? '')],
                    'session' => ['label' => 'Session', 'value' => fn (CoachAttendance $attendance): string => (string) ($attendance->trainingSession?->title ?? '')],
                    'status' => ['label' => 'Attendance Status', 'value' => fn (CoachAttendance $attendance): string => (string) $attendance->status],
                    'checked_at' => ['label' => 'Checked At', 'value' => fn (CoachAttendance $attendance): mixed => $attendance->checked_at],
                ],
            ],
            'training_sessions' => [
                'label' => 'Training Sessions',
                'description' => 'Training dates, time, branch, group, coach, private athlete, and session status.',
                'sheet' => 'Training Sessions',
                'filename' => 'training_sessions',
                'status_options' => [
                    ['value' => 'SCHEDULED', 'label' => 'Scheduled'],
                    ['value' => 'ONGOING', 'label' => 'Ongoing'],
                    ['value' => 'COMPLETED', 'label' => 'Completed'],
                    ['value' => 'CANCELLED', 'label' => 'Cancelled'],
                ],
                'date_column' => 'session_date',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->trainingSessionsQuery($filters),
                'fields' => [
                    'date' => ['label' => 'Date', 'value' => fn (TrainingSession $session): mixed => $session->session_date],
                    'title' => ['label' => 'Title', 'value' => fn (TrainingSession $session): string => (string) $session->title],
                    'session_type' => ['label' => 'Session Type', 'value' => fn (TrainingSession $session): string => (string) $session->session_type],
                    'branch_name' => ['label' => 'Branch', 'value' => fn (TrainingSession $session): string => (string) ($session->branch?->branch_name ?? '')],
                    'group_name' => ['label' => 'Group', 'value' => fn (TrainingSession $session): string => (string) ($session->group?->group_name ?? '')],
                    'coach' => ['label' => 'Primary Coach', 'value' => fn (TrainingSession $session): string => (string) ($session->primaryCoach?->user?->name ?? '')],
                    'athlete_name' => ['label' => 'Athlete Name (Private)', 'value' => fn (TrainingSession $session): string => (string) ($session->dedicatedAthlete?->user?->name ?? '')],
                    'member_number' => ['label' => 'Member Number (Private)', 'value' => fn (TrainingSession $session): string => (string) ($session->dedicatedAthlete?->member_number ?? '')],
                    'location' => ['label' => 'Location', 'value' => fn (TrainingSession $session): string => (string) ($session->location ?? '')],
                    'start_time' => ['label' => 'Start Time', 'value' => fn (TrainingSession $session): string => (string) ($session->start_time ?? '')],
                    'end_time' => ['label' => 'End Time', 'value' => fn (TrainingSession $session): string => (string) ($session->end_time ?? '')],
                    'status' => ['label' => 'Status', 'value' => fn (TrainingSession $session): string => (string) $session->status],
                ],
            ],
            'events' => [
                'label' => 'Championships and UKT Events',
                'description' => 'Event schedule, deadline, capacity, fee, organizer, and registration count.',
                'sheet' => 'Events',
                'filename' => 'events',
                'status_options' => [
                    ['value' => 'SCHEDULED', 'label' => 'Scheduled'],
                    ['value' => 'ONGOING', 'label' => 'Ongoing'],
                    ['value' => 'COMPLETED', 'label' => 'Completed'],
                    ['value' => 'CANCELLED', 'label' => 'Cancelled'],
                ],
                'date_column' => 'e_date',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->eventsQuery($filters),
                'fields' => [
                    'name' => ['label' => 'Event Name', 'value' => fn (Event $event): string => (string) $event->e_name],
                    'date' => ['label' => 'Event Date', 'value' => fn (Event $event): mixed => $event->e_date],
                    'deadline' => ['label' => 'Registration Deadline', 'value' => fn (Event $event): mixed => $event->registration_deadline],
                    'location' => ['label' => 'Location', 'value' => fn (Event $event): string => (string) ($event->location ?? '')],
                    'level' => ['label' => 'Level', 'value' => fn (Event $event): string => (string) ($event->level ?? '')],
                    'entry_fee' => ['label' => 'Entry Fee', 'value' => fn (Event $event): float => (float) ($event->entry_fee ?? 0)],
                    'max_slots' => ['label' => 'Maximum Slots', 'value' => fn (Event $event): int => (int) ($event->max_slots ?? 0)],
                    'registrations_count' => ['label' => 'Registrations', 'value' => fn (Event $event): int => (int) $event->registrations_count],
                    'organizer' => ['label' => 'Organizer', 'value' => fn (Event $event): string => (string) ($event->organizer ?? '')],
                    'contact_info' => ['label' => 'Contact Information', 'value' => fn (Event $event): string => (string) ($event->contact_info ?? '')],
                    'status' => ['label' => 'Status', 'value' => fn (Event $event): string => (string) $event->status],
                    'description' => ['label' => 'Description', 'value' => fn (Event $event): string => (string) ($event->description ?? '')],
                ],
            ],
            'event_registrations' => [
                'label' => 'Event Participants',
                'description' => 'Athlete registration details and post-event results for championships and UKT.',
                'sheet' => 'Event Participants',
                'filename' => 'event_participants',
                'date_column' => 'registered_at',
                'supports_deleted' => true,
                'query' => fn (array $filters): Builder => $this->eventRegistrationsQuery($filters),
                'fields' => [
                    'event' => ['label' => 'Event', 'value' => fn (EventRegistration $registration): string => (string) ($registration->event?->e_name ?? '')],
                    'event_date' => ['label' => 'Event Date', 'value' => fn (EventRegistration $registration): mixed => $registration->event?->e_date],
                    'athlete_name' => ['label' => 'Athlete Name', 'value' => fn (EventRegistration $registration): string => (string) ($registration->athlete?->user?->name ?? '')],
                    'member_number' => ['label' => 'Member Number', 'value' => fn (EventRegistration $registration): string => (string) ($registration->athlete?->member_number ?? '')],
                    'category' => ['label' => 'Category', 'value' => fn (EventRegistration $registration): string => (string) ($registration->category ?? '')],
                    'classification' => ['label' => 'Classification', 'value' => fn (EventRegistration $registration): string => (string) ($registration->classification ?? '')],
                    'class_name' => ['label' => 'Class', 'value' => fn (EventRegistration $registration): string => (string) ($registration->class_name ?? '')],
                    'division' => ['label' => 'Division', 'value' => fn (EventRegistration $registration): string => (string) ($registration->division ?? '')],
                    'contingent' => ['label' => 'Team / Contingent', 'value' => fn (EventRegistration $registration): string => (string) ($registration->team_contingent ?? '')],
                    'status' => ['label' => 'Registration Status', 'value' => fn (EventRegistration $registration): string => (string) ($registration->status ?? '')],
                    'result_medal' => ['label' => 'Result / Medal', 'value' => fn (EventRegistration $registration): string => (string) ($registration->result_medal ?? '')],
                    'result_class' => ['label' => 'Result Class', 'value' => fn (EventRegistration $registration): string => (string) ($registration->result_class_name ?? '')],
                    'result_division' => ['label' => 'Result Division', 'value' => fn (EventRegistration $registration): string => (string) ($registration->result_division ?? '')],
                    'registered_at' => ['label' => 'Registered At', 'value' => fn (EventRegistration $registration): mixed => $registration->registered_at ?? $registration->created_at],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $filters */
    public function makeCombinedExport(array $datasets, array $selectedFields, array $filters): CombinedSpreadsheetExport
    {
        $allFields = [];
        $headings = ['Record Source']; // Add Source column

        $fieldMap = []; // To map fields across datasets uniquely
        $definitions = $this->definitions();

        // Pass 1: Collect unique headings across all selected datasets
        foreach ($datasets as $dataset) {
            $definition = $definitions[$dataset] ?? null;
            if (! $definition) {
                continue;
            }

            $fields = $definition['fields'];
            $selected = collect($selectedFields[$dataset] ?? [])
                ->map(fn ($field) => trim((string) $field))
                ->filter(fn ($field) => array_key_exists($field, $fields))
                ->unique()
                ->values();

            foreach ($selected as $fieldKey) {
                if (! isset($fieldMap[$fieldKey])) {
                    $fieldMap[$fieldKey] = $fields[$fieldKey]['label'];
                    $headings[] = $fields[$fieldKey]['label'];
                }
            }
        }

        // Mapping from fieldKey to column index in array
        $fieldIndexMap = array_flip(array_keys($fieldMap));

        $data = [];

        // Pass 2: Fetch and map data
        foreach ($datasets as $dataset) {
            $definition = $definitions[$dataset] ?? null;
            if (! $definition) {
                continue;
            }

            $fields = $definition['fields'];
            $selected = collect($selectedFields[$dataset] ?? [])
                ->map(fn ($field) => trim((string) $field))
                ->filter(fn ($field) => array_key_exists($field, $fields))
                ->unique()
                ->values();

            if ($selected->isEmpty()) {
                continue;
            }

            $query = ($definition['query'])($filters);

            // Chunking to prevent memory exhaustion
            $query->chunk(500, function ($records) use ($dataset, $definition, $selected, $fields, $fieldIndexMap, &$data) {
                foreach ($records as $record) {
                    // Initialize array with empty strings, +1 for Source column
                    $row = array_fill(0, count($fieldIndexMap) + 1, '');
                    $row[0] = $definition['label'] ?? $dataset; // Source

                    foreach ($selected as $fieldKey) {
                        $value = ($fields[$fieldKey]['value'])($record);
                        // Field index + 1 because index 0 is Source
                        $idx = $fieldIndexMap[$fieldKey] + 1;
                        $row[$idx] = (string) $this->normalizeCell($value);
                    }
                    $data[] = $row;
                }
            });
        }

        return new CombinedSpreadsheetExport($data, $headings, 'Combined Data');
    }

    private function accountsQuery(array $filters): Builder
    {
        $query = User::query()
            ->with([
                'roleAssignments:id,user_id,role',
                'profile:id,user_id,nik_hash,nik_ciphertext',
                'athleteProfile:athlete_id,id,branch_id',
                'athleteProfile.branch:branch_id,branch_name',
                'coachProfile:coach_id,id,status,specialization',
            ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('account_status', \Illuminate\Support\Arr::wrap($filters['status']));
        }
        if (filled($filters['role'] ?? null)) {
            $query->whereHas('roleAssignments', function (\Illuminate\Database\Eloquent\Builder $q) use ($filters) {
                $q->whereIn('role', \Illuminate\Support\Arr::wrap($filters['role']));
            });
        }

        return $this->applyDateRange($query, 'created_at', $filters)->orderBy('name')->orderBy('id');
    }

    /** @param array<string, mixed> $filters */
    private function athletesQuery(array $filters): Builder
    {
        $query = Athlete::query()->with([
            'user:id,name,email,phone,gender,bday,account_status',
            'user.profile:id,user_id,address,nik_hash,nik_ciphertext',
            'branch:branch_id,branch_name',
            'group:group_id,group_name',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereHas('user', fn (\Illuminate\Database\Eloquent\Builder $userQuery): \Illuminate\Database\Eloquent\Builder => $userQuery->whereIn('account_status', \Illuminate\Support\Arr::wrap($filters['status'])));
        }
        if (filled($filters['branch'] ?? null)) {
            $query->whereIn('branch_id', \Illuminate\Support\Arr::wrap($filters['branch']));
        }
        if (filled($filters['group'] ?? null)) {
            $query->whereIn('group_id', \Illuminate\Support\Arr::wrap($filters['group']));
        }

        return $this->applyDateRange($query, 'joined_at', $filters)->orderBy('joined_at')->orderBy('athlete_id');
    }

    /** @param array<string, mixed> $filters */
    private function paymentsQuery(array $filters): Builder
    {
        $query = Payment::query()->with([
            'athlete.user:id,name,email',
            'billableUser:id,name,email',
            'payeeUser:id,name,email',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('status', \Illuminate\Support\Arr::wrap($filters['status']));
        }

        return $this->applyDateRange($query, 'payment_date', $filters)->orderBy('payment_date')->orderBy('payment_id');
    }

    /** @param array<string, mixed> $filters */
    private function athleteAttendanceQuery(array $filters): Builder
    {
        $query = Attendance::query()->with([
            'athlete.user:id,name',
            'trainingSession:training_session_id,title,session_type',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('status', \Illuminate\Support\Arr::wrap($filters['status']));
        }

        return $this->applyDateRange($query, 'date', $filters)->orderBy('date')->orderBy('athlete_attendance_id');
    }

    /** @param array<string, mixed> $filters */
    private function coachAttendanceQuery(array $filters): Builder
    {
        $query = CoachAttendance::query()->with([
            'coach.user:id,name',
            'trainingSession:training_session_id,title,session_date',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('status', \Illuminate\Support\Arr::wrap($filters['status']));
        }

        return $this->applyDateRange($query, 'checked_at', $filters)->orderBy('checked_at')->orderBy('coach_attendance_id');
    }

    /** @param array<string, mixed> $filters */
    private function trainingSessionsQuery(array $filters): Builder
    {
        $query = TrainingSession::query()->with([
            'branch:branch_id,branch_name',
            'group:group_id,group_name',
            'primaryCoach:coach_id,id',
            'primaryCoach.user:id,name',
            'dedicatedAthlete:athlete_id,id,member_number',
            'dedicatedAthlete.user:id,name',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('status', \Illuminate\Support\Arr::wrap($filters['status']));
        }
        if (filled($filters['branch'] ?? null)) {
            $query->whereIn('branch_id', \Illuminate\Support\Arr::wrap($filters['branch']));
        }
        if (filled($filters['group'] ?? null)) {
            $query->whereIn('group_id', \Illuminate\Support\Arr::wrap($filters['group']));
        }

        return $this->applyDateRange($query, 'session_date', $filters)->orderBy('session_date')->orderBy('start_time');
    }

    /** @param array<string, mixed> $filters */
    private function eventsQuery(array $filters): Builder
    {
        $query = Event::query()->withCount('registrations');

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }
        if (filled($filters['status'] ?? null)) {
            $query->whereIn('status', \Illuminate\Support\Arr::wrap($filters['status']));
        }

        return $this->applyDateRange($query, 'e_date', $filters)->orderBy('e_date')->orderBy('event_id');
    }

    /** @param array<string, mixed> $filters */
    private function eventRegistrationsQuery(array $filters): Builder
    {
        $query = EventRegistration::query()->with([
            'athlete.user:id,name',
            'event:event_id,e_name,e_date',
        ]);

        if ($this->includeDeleted($filters)) {
            $query->withTrashed();
        }

        return $this->applyDateRange($query, 'registered_at', $filters)->orderBy('registered_at')->orderBy('evrid');
    }

    /** @param array<string, mixed> $filters */
    private function applyDateRange(Builder $query, string $column, array $filters): Builder
    {
        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function includeDeleted(array $filters): bool
    {
        return filter_var($filters['include_deleted'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function paymentRecipient(Payment $payment): string
    {
        return (string) ($payment->payeeUser?->name
            ?? $payment->billableUser?->name
            ?? $payment->athlete?->user?->name
            ?? '');
    }

    private function accountBranch(User $user): string
    {
        if ($user->athleteProfile?->branch?->branch_name) {
            return $user->athleteProfile->branch->branch_name;
        }

        return $user->coachProfile ? 'Coaching team' : ($user->hasRole('admin') ? 'Head Office' : '');
    }

    private function accountStatusLabel(?string $status): string
    {
        return match ($status) {
            User::ACCOUNT_STATUS_ACTIVE => 'Active',
            User::ACCOUNT_STATUS_INVITED => 'Invited',
            User::ACCOUNT_STATUS_SUSPENDED => 'Not active',
            default => ucfirst((string) $status),
        };
    }

    private function normalizeCell(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof Collection) {
            $value = $value->implode(', ');
        }

        if (is_array($value)) {
            $value = implode(', ', array_map('strval', $value));
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_string($value) && preg_match('/^[=+\-@]/', ltrim($value)) === 1) {
            return "'".$value;
        }

        return $value ?? '';
    }
}
