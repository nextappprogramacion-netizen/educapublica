<?php

namespace App\Modules\Attendance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidAttendanceEventRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'El motivo de la anulación es estrictamente obligatorio.',
            'reason.min' => 'El motivo de anulación debe contener al menos 5 caracteres.',
            'reason.max' => 'El motivo de anulación no puede exceder los 500 caracteres.',
        ];
    }
}
