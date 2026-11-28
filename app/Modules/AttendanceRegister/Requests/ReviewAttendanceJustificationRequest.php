<?php

namespace App\Modules\AttendanceRegister\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAttendanceJustificationRequest extends FormRequest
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
        $isRejection = $this->routeIs('*.reject');

        return [
            'review_notes' => $isRejection
                ? ['required', 'string', 'min:3', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_notes.required' => 'Debe indicar el motivo del rechazo de la justificación.',
            'review_notes.min' => 'El motivo del rechazo debe tener al menos 3 caracteres.',
        ];
    }
}
