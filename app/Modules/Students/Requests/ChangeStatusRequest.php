<?php

namespace App\Modules\Students\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->user()?->can('changeStatus', $student) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,WITHDRAWN'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
            'reason.required' => 'Debe registrar el motivo del cambio de estado.',
            'reason.min' => 'El motivo debe tener al menos 3 caracteres.',
        ];
    }
}
