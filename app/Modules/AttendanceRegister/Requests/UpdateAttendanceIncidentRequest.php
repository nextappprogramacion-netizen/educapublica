<?php

namespace App\Modules\AttendanceRegister\Requests;

use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(AttendanceIncidentStatus::class)],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Debe seleccionar el nuevo estado de la incidencia.',
        ];
    }
}
