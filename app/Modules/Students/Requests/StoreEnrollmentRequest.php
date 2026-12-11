<?php

namespace App\Modules\Students\Requests;

use App\Modules\Students\Models\Student;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! app(TenantPermissions::class)->allows($user, 'students.update')) {
            return false;
        }

        $student = $this->route('student');
        abort_unless($student instanceof Student && (int) $student->institution_id === app(TenantContext::class)->idOrFail(), 404);

        return true;
    }

    public function rules(): array
    {
        $institutionId = app(TenantContext::class)->idOrFail();

        return [
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')->where('institution_id', $institutionId)],
            'school_year_id' => ['required', 'integer', Rule::exists('school_years', 'id')->where('institution_id', $institutionId)],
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
