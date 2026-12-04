<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        foreach (['name', 'code'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merged[$field] = mb_strtoupper(trim($this->input($field)), 'UTF-8');
            }
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $institutionId = app(TenantContext::class)->idOrFail();

        return [
            'educational_level_id' => [
                'required',
                Rule::exists('educational_levels', 'id')->where('institution_id', $institutionId),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('grades', 'name')
                    ->where('institution_id', $institutionId)
                    ->where('educational_level_id', $this->educational_level_id),
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('grades', 'code')
                    ->where('institution_id', $institutionId)
                    ->where('educational_level_id', $this->educational_level_id),
            ],
            'display_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'educational_level_id.required' => 'El nivel educativo es obligatorio.',
            'name.required' => 'El nombre del grado es obligatorio.',
            'name.unique' => 'Ya existe un grado con ese nombre dentro del mismo nivel educativo.',
            'code.required' => 'El código del grado es obligatorio.',
            'code.unique' => 'Ya existe un grado con ese código dentro del mismo nivel educativo.',
        ];
    }
}
