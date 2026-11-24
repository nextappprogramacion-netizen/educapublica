<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\RegisterCalendarEvent;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Requests\StoreCalendarEventRequest;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolCalendarController extends Controller
{
    public function __construct(
        protected SchoolCalendarService $service
    ) {}

    /**
     * School Calendar view with month navigation and filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('view', Institution::class);

        $schoolYears = SchoolYear::orderByDesc('starts_at')->get();
        $currentYear = SchoolYear::current()->first();

        $selectedYearId = $request->integer('school_year_id', $currentYear?->id ?? $schoolYears->first()?->id);
        $selectedSchoolYear = SchoolYear::find($selectedYearId);

        $calendar = SchoolCalendar::where('school_year_id', $selectedYearId)
            ->where('status', 'ACTIVE')
            ->first();

        // Month and Year parameters for visual calendar
        $nowLima = Carbon::now('America/Lima');
        $month = $request->integer('month', (int) $nowLima->month);
        $year = $request->integer('year', (int) ($selectedSchoolYear?->starts_at?->year ?? $nowLima->year));

        // Get events
        $eventsQuery = SchoolCalendarEvent::where('school_calendar_id', $calendar?->id)
            ->active();

        if ($request->filled('event_type')) {
            $eventsQuery->where('event_type', $request->event_type);
        }

        if ($request->filled('scope')) {
            $eventsQuery->where('scope', $request->scope);
        }

        $allEvents = (clone $eventsQuery)->orderBy('start_date')->get();

        $monthEvents = $this->service->getEventsForMonth($year, $month, $selectedYearId);

        return Inertia::render('institutional/Calendar', [
            'schoolYears' => $schoolYears,
            'selectedYearId' => $selectedYearId,
            'calendar' => $calendar,
            'month' => $month,
            'year' => $year,
            'allEvents' => $allEvents,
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
        Gate::authorize('manageCalendar', Institution::class);

        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Evento registrado en el calendario escolar.');
    }

    /**
     * Update an existing calendar event.
     */
    public function updateEvent(Request $request, SchoolCalendarEvent $event): RedirectResponse
    {
        Gate::authorize('manageCalendar', Institution::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_type' => ['required'],
            'scope' => ['required'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'affects_attendance' => ['nullable', 'boolean'],
        ]);

        $this->service->updateEvent($event, $validated, $request->user());

        return back()->with('success', 'Evento actualizado correctamente.');
    }

    /**
     * Delete a calendar event.
     */
    public function destroyEvent(SchoolCalendarEvent $event): RedirectResponse
    {
        Gate::authorize('manageCalendar', Institution::class);

        $this->service->deleteEvent($event, request()->user());

        return back()->with('success', 'Evento eliminado del calendario.');
    }
}
