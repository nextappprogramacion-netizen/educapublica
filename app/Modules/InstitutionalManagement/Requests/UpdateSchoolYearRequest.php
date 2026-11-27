<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $yearId = $this->route('schoolYear')?->id ?? $this->route('school_year')?->id ?? $this->route('schoolYear');
            $startsAt = $this->input('starts_at');
            $endsAt = $this->input('ends_at');

            if ($startsAt && $endsAt) {
                $overlapping = SchoolYear::where('status', '!=', SchoolYearStatus::ARCHIVED->value)
                    ->when($yearId, fn ($q) => $q->where('id', '!=', $yearId))
                    ->whereDate('starts_at', '<=', $endsAt)
                    ->whereDate('ends_at', '>=', $startsAt)
                    ->first();

                if ($overlapping) {
                    $v->errors()->add('starts_at', "Las fechas se superponen con el año escolar {$overlapping->name} ({$overlapping->starts_at->toDateString()} al {$overlapping->ends_at->toDateString()}).");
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
        ];
    }
}
