<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\ActivateSchoolYear;
use App\Modules\InstitutionalManagement\Actions\CreateSchoolYear;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Requests\StoreSchoolYearRequest;
use App\Modules\InstitutionalManagement\Requests\UpdateSchoolYearRequest;
use App\Modules\InstitutionalManagement\Services\SchoolYearService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SchoolYearController extends Controller
{
    public function __construct(
        protected SchoolYearService $service
    ) {}

    /**
     * List school years with their active state and enrollment stats.
     */
    public function index(): Response
    {
        Gate::authorize('view', Institution::class);

        $years = SchoolYear::withCount('enrollments')
            ->with('calendar')
            ->orderByDesc('starts_at')
            ->get();

        return Inertia::render('institutional/SchoolYears', [
            'years' => $years,
            'currentYear' => $this->service->getCurrentYear(),
        ]);
    }

    /**
     * Create a new school year.
     */
    public function store(
        StoreSchoolYearRequest $request,
        CreateSchoolYear $action
    ): RedirectResponse {
        Gate::authorize('createYear', Institution::class);

        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Año escolar creado exitosamente con su calendario correspondiente.');
    }

    /**
     * Update school year configuration.
     */
    public function update(
        UpdateSchoolYearRequest $request,
        SchoolYear $schoolYear
    ): RedirectResponse {
        Gate::authorize('updateYear', Institution::class);

        try {
            $this->service->updateYear($schoolYear, $request->validated(), $request->user());

            return back()->with('success', 'Año escolar actualizado exitosamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Transactionally activate a school year as the sole current year.
     */
    public function activate(
        Request $request,
        SchoolYear $schoolYear,
        ActivateSchoolYear $action
    ): RedirectResponse {
        Gate::authorize('activateYear', Institution::class);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = is_string($request->input('reason'))
            ? mb_strtoupper(trim($request->input('reason')), 'UTF-8')
            : null;

        try {
            $action->execute($schoolYear, $request->user(), $reason);

            return back()->with('success', "El año escolar {$schoolYear->name} ha sido activado como año vigente.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Close a school year.
     */
    public function close(Request $request, SchoolYear $schoolYear): RedirectResponse
    {
        Gate::authorize('updateYear', Institution::class);

        $reason = is_string($request->input('reason'))
            ? mb_strtoupper(trim($request->input('reason')), 'UTF-8')
            : null;

        try {
            $this->service->closeYear($schoolYear, $request->user(), $reason);

            return back()->with('success', "El año escolar {$schoolYear->name} ha sido cerrado.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Archive a school year.
     */
    public function archive(Request $request, SchoolYear $schoolYear): RedirectResponse
    {
        Gate::authorize('updateYear', Institution::class);

        try {
            $this->service->archiveYear($schoolYear, $request->user());

            return back()->with('success', "El año escolar {$schoolYear->name} ha sido archivado.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete a school year.
     */
    public function destroy(Request $request, SchoolYear $schoolYear): RedirectResponse
    {
        Gate::authorize('updateYear', Institution::class);

        $yearName = $schoolYear->name;

        try {
            $this->service->deleteYear($schoolYear, $request->user());

            return back()->with('success', "El año escolar {$yearName} ha sido eliminado correctamente.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
