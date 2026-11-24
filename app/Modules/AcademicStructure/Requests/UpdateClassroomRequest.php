<?php

namespace App\Modules\AcademicStructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('academic.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $input = [];
        foreach (['grade', 'section', 'description'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $input[$field] = mb_strtoupper(trim($this->input($field)), 'UTF-8');
            }
        }
        if (! empty($input)) {
            $this->merge($input);
        }
    }

    public function rules(): array
    {
        $classroomId = $this->route('classroom')?->id ?? $this->route('classroom');

        return [
            'educational_level_id' => ['required', 'integer', 'exists:educational_levels,id'],
            'grade' => ['required', 'string', 'max:50'],
            'section' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms')->ignore($classroomId)->where(function ($query) {
                    return $query->where('educational_level_id', $this->input('educational_level_id'))
                        ->where('grade', $this->input('grade'));
                }),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'section.unique' => 'Ya existe un aula registrada para este nivel, grado y sección.',
        ];
    }
}
