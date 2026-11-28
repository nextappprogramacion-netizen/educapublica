<?php

namespace App\Modules\AttendanceRegister\Requests;

use App\Modules\AttendanceRegister\Enums\AttendanceJustificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceJustificationRequest extends FormRequest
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
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'justification_type' => ['required', 'string', Rule::enum(AttendanceJustificationType::class)],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:1500'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Debe seleccionar un alumno.',
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'justification_type.required' => 'Debe seleccionar el tipo de justificación.',
            'reason.required' => 'El motivo resumido de la justificación es obligatorio.',
            'document.mimes' => 'El documento de sustento debe ser PDF o imagen (JPG, PNG, WEBP).',
            'document.max' => 'El documento de sustento no debe superar los 5 MB.',
        ];
    }
}
