<?php

namespace App\Modules\Attendance\Requests;

use App\Modules\Attendance\Models\AttendanceGate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceGateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code') && is_string($this->code)) {
            $this->merge([
                'code' => strtoupper(trim($this->code)),
            ]);
        }

        if ($this->has('name') && is_string($this->name)) {
            $this->merge([
                'name' => trim($this->name),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AttendanceGate|null $gate */
        $gate = $this->route('gate');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('attendance_gates', 'code')->ignore($gate?->id),
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la puerta es obligatorio.',
            'name.max' => 'El nombre no puede exceder los 100 caracteres.',
            'code.required' => 'El código de la puerta es obligatorio.',
            'code.unique' => 'Ya existe otra puerta registrada con este código.',
            'code.max' => 'El código no puede exceder los 50 caracteres.',
            'location.max' => 'La ubicación no puede exceder los 255 caracteres.',
        ];
    }
}
