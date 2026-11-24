<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolYearRequest extends FormRequest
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
        $yearId = $this->route('schoolYear')?->id ?? $this->route('school_year')?->id ?? $this->route('schoolYear');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('school_years', 'name')->ignore($yearId)],
            'code' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'enrollment_start_date' => ['nullable', 'date'],
            'enrollment_end_date' => ['nullable', 'date', 'after_or_equal:enrollment_start_date'],
            'status' => ['nullable', Rule::enum(SchoolYearStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del año escolar es obligatorio.',
            'ends_at.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
        ];
    }
}
