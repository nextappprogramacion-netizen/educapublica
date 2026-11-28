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
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStructureController extends Controller
{
    public function __construct(
        protected AcademicStructureService $service
    ) {}

    /**
     * Classrooms / sections independent view.
     */
    public function classrooms(): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/structure/Classrooms', $this->sharedStructurePayload());
    }

    /**
     * Grades independent view.
     */
    public function grades(): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/structure/Grades', $this->sharedStructurePayload());
    }

    /**
     * Educational levels independent view.
     */
    public function levels(): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/structure/Levels', $this->sharedStructurePayload());
    }

    /**
     * School shifts independent view.
     */
    public function shifts(): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/structure/Shifts', $this->sharedStructurePayload());
    }

    /**
     * Shared payload for educational structure views.
     *
     * @return array<string, mixed>
     */
    protected function sharedStructurePayload(): array
    {
        return [
            'hierarchy' => $this->service->getHierarchy(),
            'levels' => EducationalLevel::active()->orderBy('id')->get(),
            'grades' => Grade::with('level')->active()->orderBy('display_order')->get(),
            'shifts' => SchoolShift::active()->orderBy('start_time')->get(),
        ];
    }

    /**
     * Create Educational Level.
     */
    public function storeLevel(Request $request): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $this->uppercaseRequestFields($request, ['name', 'code', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'unique:educational_levels,code'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->service->createLevel($validated, $request->user());

        return back()->with('success', 'Nivel educativo creado correctamente.');
    }

    /**
     * Update Educational Level.
     */
    public function updateLevel(Request $request, EducationalLevel $educationalLevel): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $this->uppercaseRequestFields($request, ['name', 'code', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', Rule::unique('educational_levels', 'code')->ignore($educationalLevel->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->updateLevel($educationalLevel, $validated, $request->user());

            return back()->with('success', 'Nivel educativo actualizado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete Educational Level.
     */
    public function destroyLevel(EducationalLevel $educationalLevel): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        try {
            $this->service->deleteLevel($educationalLevel, request()->user());

            return back()->with('success', 'Nivel educativo eliminado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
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

        $this->uppercaseRequestFields($request, ['name']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'display_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->updateGrade($grade, $validated, $request->user());

            return back()->with('success', 'Grado académico actualizado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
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

        $this->uppercaseRequestFields($request, ['grade', 'section', 'description']);

        $validated = $request->validate([
            'educational_level_id' => ['required', 'exists:educational_levels,id'],
            'grade_id' => ['nullable', 'exists:grades,id'],
            'school_shift_id' => ['nullable', 'exists:school_shifts,id'],
            'grade' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $action->execute($validated, $request->user());

            return back()->with('success', 'Sección o aula registrada correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['section' => $e->getMessage()]);
        }
    }

    /**
     * Update Classroom / Section.
     */
    public function updateClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $this->uppercaseRequestFields($request, ['grade', 'section', 'description']);

        $validated = $request->validate([
            'grade_id' => ['nullable', 'exists:grades,id'],
            'school_shift_id' => ['nullable', 'exists:school_shifts,id'],
            'grade' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->updateClassroom($classroom, $validated, $request->user());

            return back()->with('success', 'Sección o aula actualizada correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete Classroom / Section.
     */
    public function destroyClassroom(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        try {
            $this->service->deleteClassroom($classroom, request()->user());

            return back()->with('success', 'Sección o aula eliminada correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create School Shift.
     */
    public function storeShift(Request $request): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        $this->uppercaseRequestFields($request, ['name', 'code', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:20', 'unique:school_shifts,code'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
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

        $this->uppercaseRequestFields($request, ['name', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'custom_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'custom_early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->updateShift($schoolShift, $validated, $request->user());

            return back()->with('success', 'Turno escolar actualizado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete School Shift.
     */
    public function destroyShift(SchoolShift $schoolShift): RedirectResponse
    {
        Gate::authorize('manageStructure', Institution::class);

        try {
            $this->service->deleteShift($schoolShift, request()->user());

            return back()->with('success', 'Turno escolar eliminado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  list<string>  $fields
     */
    protected function uppercaseRequestFields(Request $request, array $fields): void
    {
        $merged = [];
        foreach ($fields as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $merged[$field] = mb_strtoupper(trim($request->input($field)), 'UTF-8');
            }
        }
        if ($merged !== []) {
            $request->merge($merged);
        }
    }
}
