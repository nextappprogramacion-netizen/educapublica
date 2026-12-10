<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! app(TenantPermissions::class)->allows($user, 'institutional.calendar.manage')) {
            return false;
        }

        $event = $this->route('event');
        abort_unless($event instanceof SchoolCalendarEvent
            && (int) $event->getAttribute('institution_id') === app(TenantContext::class)->idOrFail(), 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        foreach (['title', 'description'] as $field) {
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
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_type' => ['required', Rule::enum(SchoolCalendarEventType::class)],
            'scope' => ['required', Rule::enum(SchoolHolidayScope::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'affects_attendance' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            /** @var SchoolCalendarEvent|null $event */
            $event = $this->route('event');
            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if ($event && $startDate && $endDate) {
                $institutionId = app(TenantContext::class)->idOrFail();
                $calendar = $event->calendar()->where('institution_id', $institutionId)
                    ->with(['schoolYear' => fn ($query) => $query->where('institution_id', $institutionId)])
                    ->first();
                if ($calendar?->schoolYear) {
                    if ($calendar->schoolYear->status === SchoolYearStatus::ARCHIVED) {
                        $v->errors()->add('error', 'No se pueden modificar eventos en el calendario de un año escolar archivado.');

                        return;
                    }

                    $yearStart = $calendar->schoolYear->starts_at->toDateString();
                    $yearEnd = $calendar->schoolYear->ends_at->toDateString();

                    if ($startDate < $yearStart || $startDate > $yearEnd) {
                        $v->errors()->add('start_date', "La fecha de inicio debe estar dentro del año escolar ({$calendar->schoolYear->name}: {$yearStart} al {$yearEnd}).");
                    }
                    if ($endDate < $yearStart || $endDate > $yearEnd) {
                        $v->errors()->add('end_date', "La fecha de fin debe estar dentro del año escolar ({$calendar->schoolYear->name}: {$yearStart} al {$yearEnd}).");
                    }
                }
            }

            $isAllDay = $this->has('is_all_day') ? $this->boolean('is_all_day') : true;
            $startTime = $this->input('start_time');
            $endTime = $this->input('end_time');

            if (! $isAllDay) {
                if (! $startTime) {
                    $v->errors()->add('start_time', 'La hora de inicio es obligatoria cuando el evento no es de todo el día.');
                }
                if (! $endTime) {
                    $v->errors()->add('end_time', 'La hora de fin es obligatoria cuando el evento no es de todo el día.');
                }
            }

            if ($startTime && $endTime && $endTime <= $startTime) {
                $v->errors()->add('end_time', 'La hora de fin debe ser posterior a la hora de inicio.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título del evento es obligatorio.',
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
