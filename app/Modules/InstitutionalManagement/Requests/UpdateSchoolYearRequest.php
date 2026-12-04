<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeYear = $this->route('schoolYear') ?? $this->route('school_year');
        $yearModel = $routeYear instanceof SchoolYear ? $routeYear : ($routeYear ? SchoolYear::find($routeYear) : null);

        if ($yearModel !== null && (int) $yearModel->getAttribute('institution_id') !== app(TenantContext::class)->idOrFail()) {
            abort(404);
        }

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
        $yearId = $this->route('schoolYear')?->id ?? $this->route('school_year')?->id ?? $this->route('schoolYear');
        $institutionId = app(TenantContext::class)->idOrFail();

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('school_years', 'name')->where('institution_id', $institutionId)->ignore($yearId)],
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
            $routeYear = $this->route('schoolYear') ?? $this->route('school_year');
            $yearModel = $routeYear instanceof SchoolYear ? $routeYear : ($routeYear ? SchoolYear::find($routeYear) : null);
            $yearId = $yearModel?->id;

            if ($yearModel && $yearModel->status === SchoolYearStatus::ARCHIVED) {
                $v->errors()->add('error', 'No se puede modificar un año escolar archivado (modo solo lectura).');

                return;
            }

            $startsAt = $this->input('starts_at');
            $endsAt = $this->input('ends_at');

            if ($startsAt && $endsAt) {
                $institutionId = app(TenantContext::class)->idOrFail();

                $overlapping = SchoolYear::where('institution_id', $institutionId)
                    ->where('status', '!=', SchoolYearStatus::ARCHIVED->value)
                    ->when($yearId, fn ($q) => $q->where('id', '!=', $yearId))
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

                if ($yearId) {
                    $hasOutOfRangeEvents = SchoolCalendarEvent::active()
                        ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $yearId))
                        ->where(function ($q) use ($startsAt, $endsAt) {
                            $q->whereDate('start_date', '<', $startsAt)
                                ->orWhereDate('end_date', '>', $endsAt);
                        })
                        ->exists();

                    if ($hasOutOfRangeEvents) {
                        $v->errors()->add('starts_at', 'Existen eventos activos en el calendario que quedarían fuera del nuevo rango de fechas del año escolar.');
                    }

                    $hasEnrollmentAfterEnd = StudentEnrollment::where('school_year_id', $yearId)
                        ->whereNotNull('enrolled_at')
                        ->whereDate('enrolled_at', '>', $endsAt)
                        ->exists();

                    if ($hasEnrollmentAfterEnd) {
                        $v->errors()->add('ends_at', 'Existen matrículas registradas con fecha posterior al nuevo fin del año escolar.');
                    }

                    if (Schema::hasTable('attendance_incidents')) {
                        $hasOutOfRangeIncidents = DB::table('attendance_incidents')
                            ->where('school_year_id', $yearId)
                            ->where(function ($q) use ($startsAt, $endsAt) {
                                $q->whereDate('incident_date', '<', $startsAt)
                                    ->orWhereDate('incident_date', '>', $endsAt);
                            })
                            ->exists();

                        if ($hasOutOfRangeIncidents) {
                            $v->errors()->add('starts_at', 'Existen incidencias de asistencia registradas que quedarían fuera del nuevo rango del año escolar.');
                        }
                    }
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
            'ends_at.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
            'enrollment_start_date.required_with' => 'Debe indicar la fecha de inicio de matrícula cuando define una fecha de fin.',
            'enrollment_end_date.required_with' => 'Debe indicar la fecha de fin de matrícula cuando define una fecha de inicio.',
            'enrollment_end_date.after_or_equal' => 'El fin de matrícula debe ser igual o posterior al inicio.',
        ];
    }
}
