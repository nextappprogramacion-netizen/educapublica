<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\RegisterCalendarEvent;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Requests\StoreCalendarEventRequest;
use App\Modules\InstitutionalManagement\Requests\UpdateCalendarEventRequest;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SchoolCalendarController extends Controller
{
    public function __construct(
        protected SchoolCalendarService $service
    ) {}

    /**
     * School Calendar view with month navigation and filters.
     */
    public function index(Request $request, TenantContext $context, TenantPermissions $permissions): Response
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'institutional.calendar.view'), 403);
        $institutionId = $context->idOrFail();

        $schoolYears = SchoolYear::where('institution_id', $institutionId)->orderByDesc('starts_at')->get();
        $currentYear = $schoolYears->firstWhere('is_current', true);

        $selectedYearId = $request->integer('school_year_id', $currentYear?->id ?? $schoolYears->first()?->id);
        $selectedSchoolYear = $schoolYears->find($selectedYearId);
        abort_if($selectedYearId !== 0 && $selectedSchoolYear === null, 404);

        $calendar = SchoolCalendar::where('school_year_id', $selectedYearId)
            ->where('institution_id', $institutionId)
            ->where('status', 'ACTIVE')
            ->first();

        // Month and Year parameters for visual calendar
        $nowLima = Carbon::now('America/Lima');
        $month = $request->integer('month', (int) $nowLima->month);
        $year = $request->integer('year', (int) ($selectedSchoolYear?->starts_at?->year ?? $nowLima->year));

        // Get events
        $eventsQuery = SchoolCalendarEvent::where('institution_id', $institutionId)
            ->where('school_calendar_id', $calendar?->id)
            ->active();

        if ($request->filled('event_type')) {
            $eventsQuery->where('event_type', $request->event_type);
        }

        if ($request->filled('scope')) {
            $eventsQuery->where('scope', $request->scope);
        }

        $allEvents = (clone $eventsQuery)->orderBy('start_date')->get();

        $vacationEvents = SchoolCalendarEvent::where('institution_id', $institutionId)
            ->where('school_calendar_id', $calendar?->id)
            ->active()
            ->where('event_type', SchoolCalendarEventType::VACATION->value)
            ->orderBy('start_date')
            ->get();

        $monthEvents = $this->service->getEventsForMonth(
            year: $year,
            month: $month,
            schoolYearId: $selectedYearId,
            eventType: $request->filled('event_type') ? (string) $request->input('event_type') : null,
            scope: $request->filled('scope') ? (string) $request->input('scope') : null,
            institutionId: $institutionId,
        );

        return Inertia::render('institutional/Calendar', [
            'schoolYears' => $schoolYears,
            'selectedYearId' => $selectedYearId,
            'calendar' => $calendar,
            'month' => $month,
            'year' => $year,
            'allEvents' => $allEvents,
            'vacationEvents' => $vacationEvents,
            'monthEvents' => $monthEvents,
            'eventTypes' => collect(SchoolCalendarEventType::cases())->map(fn ($type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'color' => $type->colorClass(),
                'default_affects_attendance' => $type->defaultAffectsAttendance(),
            ]),
            'scopes' => collect(SchoolHolidayScope::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
            'filters' => $request->only(['school_year_id', 'month', 'year', 'event_type', 'scope']),
        ]);
    }

    /**
     * Store new calendar event (holiday, vacation, suspension, milestone).
     */
    public function storeEvent(
        StoreCalendarEventRequest $request,
        RegisterCalendarEvent $action
    ): RedirectResponse {
        try {
            $action->execute($request->validated(), $request->user());

            return back()->with('success', 'Evento registrado en el calendario escolar.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing calendar event.
     */
    public function updateEvent(UpdateCalendarEventRequest $request, SchoolCalendarEvent $event): RedirectResponse
    {
        try {
            $this->service->updateEvent($event, $request->validated(), $request->user());

            return back()->with('success', 'Evento actualizado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete a calendar event.
     */
    public function destroyEvent(Request $request, SchoolCalendarEvent $event, TenantContext $context, TenantPermissions $permissions): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'institutional.calendar.manage'), 403);
        abort_unless((int) $event->getAttribute('institution_id') === $context->idOrFail(), 404);

        try {
            $this->service->deleteEvent($event, $user);

            return back()->with('success', 'Evento eliminado del calendario.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
