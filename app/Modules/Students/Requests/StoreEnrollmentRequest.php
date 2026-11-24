<?php

namespace App\Modules\Students\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->user()?->can('assignClassroom', $student) ?? false;
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'enrolled_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'classroom_id.required' => 'Debe seleccionar un aula.',
            'classroom_id.exists' => 'El aula seleccionada no existe.',
            'school_year_id.required' => 'Debe seleccionar un año escolar.',
            'school_year_id.exists' => 'El año escolar seleccionado no existe.',
        ];
    }
}
