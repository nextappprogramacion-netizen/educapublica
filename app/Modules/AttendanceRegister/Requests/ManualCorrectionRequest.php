<?php

namespace App\Modules\AttendanceRegister\Requests;

use App\Modules\Attendance\Enums\AttendanceEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualCorrectionRequest extends FormRequest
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
            'event_type' => ['required', 'string', Rule::enum(AttendanceEventType::class)],
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'gate_id' => ['required', 'integer', 'exists:attendance_gates,id'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'El alumno es obligatorio.',
            'event_type.required' => 'Debe seleccionar el tipo de movimiento (Ingreso o Salida).',
            'date.required' => 'La fecha del movimiento es obligatoria.',
            'time.required' => 'La hora del movimiento es obligatoria.',
            'time.regex' => 'El formato de hora debe ser HH:MM.',
            'gate_id.required' => 'Debe seleccionar el punto de control.',
            'reason.required' => 'El motivo de la corrección administrativa es estrictamente obligatorio.',
            'reason.min' => 'El motivo de la corrección debe contener al menos 5 caracteres.',
        ];
    }
}
