<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SchoolCalendarService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Determine whether a given calendar date is an official school/academic day.
     * Checks weekends, school year bounds, and events that affect attendance.
     */
    public function isSchoolDay(CarbonInterface $date): bool
    {
        $limaDate = Carbon::parse($date)->setTimezone('America/Lima');

        // Weekends (Saturday & Sunday) are not regular school days
        if ($limaDate->isWeekend()) {
            return false;
        }

        $dateString = $limaDate->toDateString();

        // Check if within active current school year
        $currentYear = SchoolYear::where('is_current', true)->first();
        if (! $currentYear) {
            return false;
        }

        if ($dateString < $currentYear->starts_at->toDateString() || $dateString > $currentYear->ends_at->toDateString()) {
            return false;
        }

        // Check if there are any events affecting attendance on this date (holiday, vacation, suspension)
        return ! $this->isAttendanceAffected($date);
    }

    /**
     * Get all active calendar events for a specific date within the current school year.
     *
     * @return Collection<int, SchoolCalendarEvent>
     */
    public function getEventsForDate(CarbonInterface $date): Collection
    {
        $dateString = Carbon::parse($date)->setTimezone('America/Lima')->toDateString();

        return SchoolCalendarEvent::with('calendar.schoolYear')
            ->active()
            ->whereHas('calendar', function ($q) {
                $q->where('status', 'ACTIVE')
                    ->whereHas('schoolYear', fn ($sq) => $sq->where('is_current', true));
            })
            ->onDate($dateString)
            ->get();
    }

    /**
     * Check if a given date has active events affecting student attendance in the current school year.
     */
    public function isAttendanceAffected(CarbonInterface $date): bool
    {
        $dateString = Carbon::parse($date)->setTimezone('America/Lima')->toDateString();

        return SchoolCalendarEvent::active()
            ->whereHas('calendar', function ($q) {
                $q->where('status', 'ACTIVE')
                    ->whereHas('schoolYear', fn ($sq) => $sq->where('is_current', true));
            })
            ->onDate($dateString)
            ->where('affects_attendance', true)
            ->exists();
    }

    /**
     * Get calendar events for a month in a specific year.
     *
     * @return Collection<int, SchoolCalendarEvent>
     */
    public function getEventsForMonth(
        int $year,
        int $month,
        ?int $schoolYearId = null,
        ?string $eventType = null,
        ?string $scope = null
    ): Collection {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'America/Lima')->startOfMonth()->toDateString();
        $endOfMonth = Carbon::createFromDate($year, $month, 1, 'America/Lima')->endOfMonth()->toDateString();

        $query = SchoolCalendarEvent::with('calendar.schoolYear')
            ->active()
            ->whereDate('start_date', '<=', $endOfMonth)
            ->whereDate('end_date', '>=', $startOfMonth)
            ->orderBy('start_date');

        if ($schoolYearId) {
            $query->whereHas('calendar', fn ($q) => $q->where('school_year_id', $schoolYearId)->where('status', 'ACTIVE'));
        }

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        if ($scope) {
            $query->where('scope', $scope);
        }

        return $query->get();
    }

    /**
     * Create a calendar event (holiday, vacation, suspension, milestone).
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvent(array $data, ?User $user = null): SchoolCalendarEvent
    {
        return DB::transaction(function () use ($data, $user) {
            if ($data['end_date'] < $data['start_date']) {
                throw new InvalidArgumentException('La fecha final no puede ser anterior a la fecha de inicio.');
            }

            // If affects_attendance was not explicitly specified, default according to event type
            if (! isset($data['affects_attendance']) && isset($data['event_type'])) {
                $type = $data['event_type'] instanceof SchoolCalendarEventType
                    ? $data['event_type']
                    : SchoolCalendarEventType::tryFrom($data['event_type']);

                $data['affects_attendance'] = $type?->defaultAffectsAttendance() ?? false;
            }

            $data['created_by'] = $user?->id;
            $data['status'] = $data['status'] ?? 'ACTIVE';

            $event = SchoolCalendarEvent::create($data);

            $this->auditService->log(
                action: 'CREATE_CALENDAR_EVENT',
                auditable: $event,
                oldValues: null,
                newValues: $event->toArray(),
                user: $user,
                reason: "Registro de evento en calendario: {$event->title}"
            );

            return $event;
        });
    }

    /**
     * Update an existing calendar event.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(SchoolCalendarEvent $event, array $data, ?User $user = null): SchoolCalendarEvent
    {
        return DB::transaction(function () use ($event, $data, $user) {
            if (isset($data['start_date'], $data['end_date']) && $data['end_date'] < $data['start_date']) {
                throw new InvalidArgumentException('La fecha final no puede ser anterior a la fecha de inicio.');
            }

            $oldValues = $event->toArray();
            $event->update($data);

            $this->auditService->log(
                action: 'UPDATE_CALENDAR_EVENT',
                auditable: $event,
                oldValues: $oldValues,
                newValues: $event->toArray(),
                user: $user,
                reason: "Actualización de evento: {$event->title}"
            );

            return $event;
        });
    }

    /**
     * Delete a calendar event.
     */
    public function deleteEvent(SchoolCalendarEvent $event, ?User $user = null): void
    {
        DB::transaction(function () use ($event, $user) {
            $oldValues = $event->toArray();
            $event->delete();

            $this->auditService->log(
                action: 'DELETE_CALENDAR_EVENT',
                auditable: $event,
                oldValues: $oldValues,
                newValues: null,
                user: $user,
                reason: "Eliminación de evento en calendario: {$event->title}"
            );
        });
    }
}
