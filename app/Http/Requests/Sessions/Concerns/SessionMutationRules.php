<?php

namespace App\Http\Requests\Sessions\Concerns;

use App\Support\Domain\SessionStatus;
use Illuminate\Validation\Rule;

trait SessionMutationRules
{
    protected function sessionRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'branch_id' => ['required', 'exists:branches,branch_id'],
            'group_id' => ['nullable', 'exists:class_groups,group_id'],
            'coach_id' => [
                'nullable',
                'string',
                Rule::exists('coaches', 'coach_id')->where(fn ($query) => $query->where('status', 'active')->whereNull('deleted_at')),
            ],
            'coach_ids' => ['nullable', 'array'],
            'coach_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('coaches', 'coach_id')->where(fn ($query) => $query->where('status', 'active')->whereNull('deleted_at')),
            ],
            'session_type' => ['nullable', 'string', Rule::in(['reguler', 'prestasi', 'private', 'pemula', 'sparring'])],
            'dedicated_athlete_id' => [
                'nullable',
                'string',
                Rule::exists('athletes', 'athlete_id')->whereNull('deleted_at'),
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', Rule::in(SessionStatus::ALL)],
        ];
    }
}
