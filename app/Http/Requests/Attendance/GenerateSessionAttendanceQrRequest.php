<?php

namespace App\Http\Requests\Attendance;

use App\Models\TrainingSession;
use Illuminate\Foundation\Http\FormRequest;

class GenerateSessionAttendanceQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');

        return $this->user() !== null
            && $session instanceof TrainingSession
            && $this->user()->can('manageAttendanceQr', $session);
    }

    public function rules(): array
    {
        return [
            'ttl_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'late_after_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
        ];
    }
}
