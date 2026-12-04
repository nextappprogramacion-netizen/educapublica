<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSchoolYearRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:50', Rule::unique('school_years', 'name')->where('institution_id', $institutionId)],
            'code' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'enrollment_start_date' => ['nullable', 'required_with:enrollment_end_date', 'date'],
            'enrollment_end_date' => ['nullable', 'required_with:enrollment_start_date', 'date', 'after_or_equal:enrollment_start_date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $startsAt = $this->input('starts_at');
            $endsAt = $this->input('ends_at');

            if ($startsAt && $endsAt) {
                $institutionId = app(TenantContext::class)->idOrFail();

                $overlapping = SchoolYear::where('institution_id', $institutionId)
                    ->where('status', '!=', SchoolYearStatus::ARCHIVED->value)
                    ->whereDate('starts_at', '<=', $endsAt)
                    ->whereDate('ends_at', '>=', $startsAt)
                    ->first();

                if ($overlapping) {
                    $v->errors()->add('starts_at', "Las fechas se superponen con el año escolar {$overlapping->name} ({$overlapping->starts_at->toDateString()} al {$overlapping->ends_at->toDateString()}).");
                }

                $enrollmentStart = $this->input('enrollment_start_date');
                if ($enrollmentStart && $enrollmentStart > $endsAt) {
                    $v->errors()->add('enrollment_start_date', 'El inicio de matrícula no puede ser posterior al fin del año escolar.');
                }

                $enrollmentEnd = $this->input('enrollment_end_date');
                if ($enrollmentEnd && $enrollmentEnd > $endsAt) {
                    $v->errors()->add('enrollment_end_date', 'El fin de matrícula no puede ser posterior al fin del año escolar.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del año escolar es obligatorio.',
            'name.unique' => 'Ya existe un año escolar registrado con ese nombre.',
            'starts_at.required' => 'La fecha de inicio es obligatoria.',
            'ends_at.required' => 'La fecha de fin es obligatoria.',
            'ends_at.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
            'enrollment_start_date.required_with' => 'Debe indicar la fecha de inicio de matrícula cuando define una fecha de fin.',
            'enrollment_end_date.required_with' => 'Debe indicar la fecha de fin de matrícula cuando define una fecha de inicio.',
            'enrollment_end_date.after_or_equal' => 'El fin de matrícula debe ser igual o posterior al inicio.',
        ];
    }
}
