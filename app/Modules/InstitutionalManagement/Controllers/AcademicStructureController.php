<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\CreateClassroom;
use App\Modules\InstitutionalManagement\Actions\CreateGrade;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Requests\StoreGradeRequest;
use App\Modules\InstitutionalManagement\Services\AcademicStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStructureController extends Controller
{
    public function __construct(
        protected AcademicStructureService $service
    ) {}

    /**
     * Educational structure hierarchy view (Nivel -> Grados -> Secciones con Turnos).
     */
    public function index(): Response
    {
        Gate::authorize('view', Institution::class);

        $hierarchy = $this->service->getHierarchy();
        $levels = EducationalLevel::active()->get();
        $grades = Grade::with('level')->active()->orderBy('display_order')->get();
        $shifts = SchoolShift::active()->get();

        return Inertia::render('institutional/AcademicStructure', [
            'hierarchy' => $hierarchy,
            'levels' => $levels,
            'grades' => $grades,
            'shifts' => $shifts,
        ]);
    }

    /**
     * Create Grade.
     */
    public function storeGrade(StoreGradeRequest $request, CreateGrade $action): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Grado académico creado correctamente.');
    }

    /**
     * Update Grade.
     */
    public function updateGrade(Request $request, Grade $grade): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'display_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->service->updateGrade($grade, $validated, $request->user());

        return back()->with('success', 'Grado académico actualizado correctamente.');
    }

    /**
     * Delete Grade.
     */
    public function destroyGrade(Grade $grade): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        try {
            $this->service->deleteGrade($grade, request()->user());

            return back()->with('success', 'Grado eliminado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create Classroom / Section.
     */
    public function storeClassroom(Request $request, CreateClassroom $action): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $validated = $request->validate([
            'educational_level_id' => ['required', 'exists:educational_levels,id'],
            'grade_id' => ['nullable', 'exists:grades,id'],
            'school_shift_id' => ['nullable', 'exists:school_shifts,id'],
            'grade' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $action->execute($validated, $request->user());

        return back()->with('success', 'Sección o aula registrada correctamente.');
    }

    /**
     * Update Classroom / Section.
     */
    public function updateClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $validated = $request->validate([
            'grade_id' => ['nullable', 'exists:grades,id'],
            'school_shift_id' => ['nullable', 'exists:school_shifts,id'],
            'grade' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->service->updateClassroom($classroom, $validated, $request->user());

        return back()->with('success', 'Sección o aula actualizada correctamente.');
    }

    /**
     * Create School Shift.
     */
    public function storeShift(Request $request): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:20', 'unique:school_shifts,code'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'custom_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'custom_early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $this->service->createShift($validated, $request->user());

        return back()->with('success', 'Turno escolar creado correctamente.');
    }

    /**
     * Update School Shift.
     */
    public function updateShift(Request $request, SchoolShift $schoolShift): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'custom_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'custom_early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->service->updateShift($schoolShift, $validated, $request->user());

        return back()->with('success', 'Turno escolar actualizado correctamente.');
    }
}
