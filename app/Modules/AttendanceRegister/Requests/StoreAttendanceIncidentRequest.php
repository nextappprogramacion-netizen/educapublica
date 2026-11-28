<?php

namespace App\Modules\AttendanceRegister\Requests;

use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceIncidentRequest extends FormRequest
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
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'incident_date' => ['required', 'date'],
            'incident_type' => ['required', 'string', Rule::enum(AttendanceIncidentType::class)],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'attendance_event_id' => ['nullable', 'integer', 'exists:attendance_events,id'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Debe seleccionar un alumno.',
            'incident_date.required' => 'La fecha de la incidencia es obligatoria.',
            'incident_type.required' => 'Debe seleccionar el tipo de incidencia.',
            'description.required' => 'La descripción de la incidencia es obligatoria.',
            'description.min' => 'La descripción debe tener al menos 5 caracteres.',
        ];
    }
}
