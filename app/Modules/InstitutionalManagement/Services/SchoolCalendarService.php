<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SchoolCalendarService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Resolve the non-draft SchoolYear containing a Lima date (preferring current/active).
     */
    protected function resolveYearForDate(string $dateString, ?int $institutionId): ?SchoolYear
    {
        return SchoolYear::query()
            ->when($institutionId !== null, fn ($query) => $query->where('institution_id', $institutionId))
            ->where('status', '!=', SchoolYearStatus::DRAFT->value)
            ->whereDate('starts_at', '<=', $dateString)
            ->whereDate('ends_at', '>=', $dateString)
            ->orderByDesc('is_current')
            ->orderByDesc('is_active')
            ->first();
    }

    /**
     * Determine whether a given calendar date is an official school/academic day.
     * Checks weekends, school year bounds, and events that affect attendance.
     */
    public function isSchoolDay(CarbonInterface $date, ?int $institutionId = null): bool
    {
        $limaDate = Carbon::parse($date)->setTimezone('America/Lima');

        // Weekends (Saturday & Sunday) are not regular school days
        if ($limaDate->isWeekend()) {
            return false;
        }

        $dateString = $limaDate->toDateString();
        $institutionId ??= app(TenantContext::class)->id();
        $targetYear = $this->resolveYearForDate($dateString, $institutionId);

        if (! $targetYear) {
            return false;
        }

        // Check if there are any events affecting attendance on this date (holiday, vacation, suspension)
        return ! $this->activeEvents($institutionId, $targetYear->id)
            ->onDate($dateString)
            ->where('affects_attendance', true)
            ->exists();
    }

    /**
     * Get all active calendar events for a specific date within its corresponding non-draft school year.
     *
     * @return Collection<int, SchoolCalendarEvent>
     */
    public function getEventsForDate(CarbonInterface $date, ?int $institutionId = null): Collection
    {
        $dateString = Carbon::parse($date)->setTimezone('America/Lima')->toDateString();
        $institutionId ??= app(TenantContext::class)->id();
        $targetYear = $this->resolveYearForDate($dateString, $institutionId);

        if (! $targetYear) {
            return new Collection;
        }

        return $this->activeEvents($institutionId, $targetYear->id)
            ->with('calendar.schoolYear')
            ->onDate($dateString)
            ->get();
    }

    /**
     * Check if a given date has active events affecting student attendance in its non-draft school year.
     */
    public function isAttendanceAffected(CarbonInterface $date, ?int $institutionId = null): bool
    {
        $dateString = Carbon::parse($date)->setTimezone('America/Lima')->toDateString();
        $institutionId ??= app(TenantContext::class)->id();
        $targetYear = $this->resolveYearForDate($dateString, $institutionId);

        if (! $targetYear) {
            return false;
        }

        return $this->activeEvents($institutionId, $targetYear->id)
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
        ?string $scope = null,
        ?int $institutionId = null,
    ): Collection {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'America/Lima')->startOfMonth()->toDateString();
        $endOfMonth = Carbon::createFromDate($year, $month, 1, 'America/Lima')->endOfMonth()->toDateString();

        $institutionId ??= app(TenantContext::class)->id();
        $query = $this->activeEvents($institutionId, $schoolYearId ?: null)
            ->with('calendar.schoolYear')
            ->whereDate('start_date', '<=', $endOfMonth)
            ->whereDate('end_date', '>=', $startOfMonth)
            ->orderBy('start_date');

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        if ($scope) {
            $query->where('scope', $scope);
        }

        return $query->get();
    }

    /** @return Builder<SchoolCalendarEvent> */
    private function activeEvents(?int $institutionId, ?int $schoolYearId): Builder
    {
        $events = SchoolCalendarEvent::active();

        if ($institutionId !== null) {
            $events->where('institution_id', $institutionId);
        }

        if ($institutionId !== null || $schoolYearId !== null) {
            $events->whereHas('calendar', function ($calendar) use ($institutionId, $schoolYearId) {
                $calendar->where('status', 'ACTIVE')
                    ->when($schoolYearId !== null, fn ($query) => $query->where('school_year_id', $schoolYearId));

                if ($institutionId !== null) {
                    $calendar->where('institution_id', $institutionId)
                        ->whereHas('schoolYear', fn ($year) => $year->where('institution_id', $institutionId));
                }
            });
        }

        return $events;
    }

    private function findCalendar(?int $calendarId, ?int $institutionId): ?SchoolCalendar
    {
        $query = SchoolCalendar::with('schoolYear');

        if ($institutionId === null) {
            return $query->find($calendarId);
        }

        return $query->where('institution_id', $institutionId)
            ->whereHas('schoolYear', fn ($year) => $year->where('institution_id', $institutionId))
            ->findOrFail($calendarId);
    }

    /**
     * Create a calendar event (holiday, vacation, suspension, milestone).
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvent(array $data, ?User $user = null): SchoolCalendarEvent
    {
        return DB::transaction(function () use ($data, $user) {
            $institutionId = app(TenantContext::class)->id();
            $calendar = $this->findCalendar((int) $data['school_calendar_id'], $institutionId);
            if ($calendar?->schoolYear?->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException('No se pueden registrar eventos en el calendario de un año escolar archivado.');
            }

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

            if (($data['is_all_day'] ?? true) === true) {
                $data['is_all_day'] = true;
                $data['start_time'] = null;
                $data['end_time'] = null;
            }

            $data['created_by'] = $user?->id;
            $data['status'] = $data['status'] ?? 'ACTIVE';

            $event = new SchoolCalendarEvent($data);
            $event->setAttribute('institution_id', $calendar?->getAttribute('institution_id'));
            $event->save();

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
            $calendar = $this->findCalendar($event->school_calendar_id, app(TenantContext::class)->id());
            if ($calendar?->schoolYear?->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException('No se pueden modificar eventos en el calendario de un año escolar archivado.');
            }

            $effectiveStart = (string) ($data['start_date'] ?? $event->start_date->toDateString());
            $effectiveEnd = (string) ($data['end_date'] ?? $event->end_date->toDateString());

            if ($effectiveEnd < $effectiveStart) {
                throw new InvalidArgumentException('La fecha final no puede ser anterior a la fecha de inicio.');
            }

            if (array_key_exists('is_all_day', $data) && (bool) $data['is_all_day'] === true) {
                $data['start_time'] = null;
                $data['end_time'] = null;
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
            $calendar = $this->findCalendar($event->school_calendar_id, app(TenantContext::class)->id());
            if ($calendar?->schoolYear?->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException('No se pueden eliminar eventos en el calendario de un año escolar archivado.');
            }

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

    /**
     * Seed Peru's official national holidays that fall within the calendar's school year range.
     */
    public function seedPeruNationalHolidaysForCalendar(SchoolCalendar $calendar, ?User $user = null): int
    {
        $calendar->loadMissing('schoolYear');
        $schoolYear = $calendar->schoolYear;

        if (! $schoolYear) {
            return 0;
        }

        $rangeStart = $schoolYear->starts_at->toDateString();
        $rangeEnd = $schoolYear->ends_at->toDateString();
        $startYear = (int) $schoolYear->starts_at->year;
        $endYear = (int) $schoolYear->ends_at->year;

        $createdCount = 0;

        for ($y = $startYear; $y <= $endYear; $y++) {
            foreach ($this->getPeruNationalHolidaysForYear($y) as $holiday) {
                if ($holiday['date'] < $rangeStart || $holiday['date'] > $rangeEnd) {
                    continue;
                }

                $event = SchoolCalendarEvent::unguarded(fn () => SchoolCalendarEvent::firstOrCreate(
                    [
                        'school_calendar_id' => $calendar->id,
                        'start_date' => $holiday['date'],
                        'end_date' => $holiday['date'],
                        'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                    ],
                    [
                        'title' => $holiday['title'],
                        'description' => 'Feriado nacional oficial del Perú',
                        'scope' => SchoolHolidayScope::NATIONAL->value,
                        'is_all_day' => true,
                        'affects_attendance' => true,
                        'status' => 'ACTIVE',
                        'created_by' => $user?->id,
                        'institution_id' => $calendar->getAttribute('institution_id'),
                    ]
                ));

                if ($event->wasRecentlyCreated) {
                    $createdCount++;
                }
            }
        }

        return $createdCount;
    }

    /**
     * Compute Peru's 16 official national holidays for a given Gregorian year.
     *
     * @return list<array{date: string, title: string}>
     */
    public function getPeruNationalHolidaysForYear(int $year): array
    {
        $easter = $this->calculateEasterSunday($year);
        $maundyThursday = $easter->copy()->subDays(3)->toDateString();
        $goodFriday = $easter->copy()->subDays(2)->toDateString();

        return [
            ['date' => sprintf('%04d-01-01', $year), 'title' => 'Año Nuevo'],
            ['date' => $maundyThursday, 'title' => 'Jueves Santo'],
            ['date' => $goodFriday, 'title' => 'Viernes Santo'],
            ['date' => sprintf('%04d-05-01', $year), 'title' => 'Día del Trabajo'],
            ['date' => sprintf('%04d-06-07', $year), 'title' => 'Batalla de Arica y Día de la Bandera'],
            ['date' => sprintf('%04d-06-29', $year), 'title' => 'San Pedro y San Pablo'],
            ['date' => sprintf('%04d-07-23', $year), 'title' => 'Día de la Fuerza Aérea del Perú'],
            ['date' => sprintf('%04d-07-28', $year), 'title' => 'Fiestas Patrias (Independencia del Perú)'],
            ['date' => sprintf('%04d-07-29', $year), 'title' => 'Fiestas Patrias'],
            ['date' => sprintf('%04d-08-06', $year), 'title' => 'Batalla de Junín'],
            ['date' => sprintf('%04d-08-30', $year), 'title' => 'Santa Rosa de Lima'],
            ['date' => sprintf('%04d-10-08', $year), 'title' => 'Combate de Angamos'],
            ['date' => sprintf('%04d-11-01', $year), 'title' => 'Día de Todos los Santos'],
            ['date' => sprintf('%04d-12-08', $year), 'title' => 'Inmaculada Concepción'],
            ['date' => sprintf('%04d-12-09', $year), 'title' => 'Batalla de Ayacucho'],
            ['date' => sprintf('%04d-12-25', $year), 'title' => 'Navidad'],
        ];
    }

    /**
     * Anonymous Gregorian algorithm (Meeus/Jones/Butcher) for Easter Sunday.
     */
    protected function calculateEasterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::createFromDate($year, $month, $day, 'America/Lima');
    }
}
