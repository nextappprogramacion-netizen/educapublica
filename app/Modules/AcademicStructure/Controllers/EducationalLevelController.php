<?php

namespace App\Modules\AcademicStructure\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AcademicStructure\Models\EducationalLevel;
use App\Modules\AcademicStructure\Requests\StoreEducationalLevelRequest;
use App\Modules\AcademicStructure\Requests\UpdateEducationalLevelRequest;
use App\Modules\AcademicStructure\Services\AcademicService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EducationalLevelController extends Controller
{
    public function __construct(
        protected AcademicService $academicService
    ) {}

    public function index(): Response
    {
        $levels = $this->academicService->getLevels();

        return Inertia::render('academic/levels/Index', [
            'levels' => $levels,
        ]);
    }

    public function store(StoreEducationalLevelRequest $request): RedirectResponse
    {
        $level = $this->academicService->createLevel($request->validated());

        return back()->with('success', "Nivel educativo '{$level->name}' creado exitosamente.");
    }

    public function update(UpdateEducationalLevelRequest $request, EducationalLevel $level): RedirectResponse
    {
        $this->academicService->updateLevel($level, $request->validated());

        return back()->with('success', "Nivel educativo '{$level->name}' actualizado correctamente.");
    }
}
