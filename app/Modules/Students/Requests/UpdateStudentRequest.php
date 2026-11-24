<?php

namespace App\Modules\Students\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->user()?->can('update', $student) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $upperFields = [
            'code',
            'document_type',
            'document_number',
            'first_name',
            'last_name',
            'gender',
            'address',
            'phone',
            'guardian_name',
            'guardian_relationship',
            'guardian_phone',
            'guardian_document_number',
        ];

        $lowerFields = [
            'email',
            'guardian_email',
        ];

        $input = [];
        foreach ($upperFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $input[$field] = mb_strtoupper(trim($this->input($field)), 'UTF-8');
            }
        }

        foreach ($lowerFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $input[$field] = mb_strtolower(trim($this->input($field)), 'UTF-8');
            }
        }

        if (! empty($input)) {
            $this->merge($input);
        }
    }

    public function rules(): array
    {
        $studentId = $this->route('student')?->id ?? $this->route('student');

        return [
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('students', 'code')->ignore($studentId)->whereNull('deleted_at'),
            ],
            'document_type' => ['nullable', 'string', 'max:20'],
            'document_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('students', 'document_number')->ignore($studentId)->whereNull('deleted_at'),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'photo' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_document_number' => ['nullable', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre del alumno es obligatorio.',
            'last_name.required' => 'Los apellidos del alumno son obligatorios.',
            'code.unique' => 'El código de alumno ya está registrado.',
            'document_number.unique' => 'El número de documento ya está registrado para otro alumno.',
            'photo.mimes' => 'La fotografía debe ser un archivo en formato JPEG, JPG, PNG o WEBP.',
            'photo.max' => 'El tamaño máximo de la fotografía es de 2 MB.',
        ];
    }
}
