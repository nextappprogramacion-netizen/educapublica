<?php

namespace App\Modules\AcademicStructure\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AcademicStructure\Models\Classroom;
use App\Modules\AcademicStructure\Requests\StoreClassroomRequest;
use App\Modules\AcademicStructure\Requests\UpdateClassroomRequest;
use App\Modules\AcademicStructure\Services\AcademicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function __construct(
        protected AcademicService $academicService
    ) {}

    public function index(Request $request): Response
    {
        $levelId = $request->query('level_id') ? (int) $request->query('level_id') : null;
        $classrooms = $this->academicService->getClassrooms($levelId);
        $levels = $this->academicService->getLevels();

        return Inertia::render('academic/classrooms/Index', [
            'classrooms' => $classrooms,
            'levels' => $levels,
            'selectedLevelId' => $levelId,
        ]);
    }

    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        $classroom = $this->academicService->createClassroom($request->validated());

        return back()->with('success', "Aula '{$classroom->full_name}' registrada exitosamente.");
    }

    public function update(UpdateClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $this->academicService->updateClassroom($classroom, $request->validated());

        return back()->with('success', "Aula '{$classroom->full_name}' actualizada correctamente.");
    }
}
