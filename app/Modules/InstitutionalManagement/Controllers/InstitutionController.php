<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\UpdateInstitution;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Requests\UpdateInstitutionRequest;
use App\Modules\InstitutionalManagement\Services\InstitutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionController extends Controller
{
    public function __construct(
        protected InstitutionService $service
    ) {}

    /**
     * Institutional overview and dashboard.
     */
    public function dashboard(): Response
    {
        Gate::authorize('view', Institution::class);

        $institution = $this->service->getInstitution();
        $currentYear = SchoolYear::current()->first();

        $metrics = [
            'active_levels' => EducationalLevel::active()->count(),
            'total_grades' => Grade::active()->count(),
            'total_classrooms' => Classroom::active()->count(),
            'total_shifts' => SchoolShift::active()->count(),
        ];

        // Upcoming 5 calendar events
        $upcomingEvents = SchoolCalendarEvent::with('calendar.schoolYear')
            ->active()
            ->where('end_date', '>=', now('America/Lima')->toDateString())
            ->orderBy('start_date')
            ->take(5)
            ->get();

        return Inertia::render('institutional/Dashboard', [
            'institution' => $institution,
            'currentYear' => $currentYear,
            'metrics' => $metrics,
            'upcomingEvents' => $upcomingEvents,
        ]);
    }

    /**
     * Institutional settings view.
     */
    public function edit(): Response
    {
        Gate::authorize('manageInstitution', Institution::class);

        return Inertia::render('institutional/Settings', [
            'institution' => $this->service->getInstitution(),
        ]);
    }

    /**
     * Update institutional data and logo.
     */
    public function update(
        UpdateInstitutionRequest $request,
        UpdateInstitution $action
    ): RedirectResponse {
        Gate::authorize('manageInstitution', Institution::class);

        $data = $request->validated();
        $logo = $request->file('logo');

        $action->execute(
            data: $data,
            logo: $logo,
            user: $request->user(),
            reason: $request->input('reason')
        );

        return back()->with('success', 'Datos institucionales actualizados correctamente.');
    }

    /**
     * Delete institutional logo.
     */
    public function deleteLogo(Request $request): RedirectResponse
    {
        Gate::authorize('manageInstitution', Institution::class);

        $this->service->deleteLogo($request->user());

        return back()->with('success', 'Logo institucional eliminado correctamente.');
    }
}
