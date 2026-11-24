<?php

namespace App\Modules\AcademicStructure\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AcademicStructure\Models\SchoolYear;
use App\Modules\AcademicStructure\Requests\StoreSchoolYearRequest;
use App\Modules\AcademicStructure\Services\AcademicService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SchoolYearController extends Controller
{
    public function __construct(
        protected AcademicService $academicService
    ) {}

    public function index(): Response
    {
        $schoolYears = $this->academicService->getSchoolYears();

        return Inertia::render('academic/school-years/Index', [
            'schoolYears' => $schoolYears,
        ]);
    }

    public function store(StoreSchoolYearRequest $request): RedirectResponse
    {
        $schoolYear = $this->academicService->createSchoolYear($request->validated());

        return back()->with('success', "Año escolar '{$schoolYear->name}' registrado exitosamente.");
    }

    public function activate(SchoolYear $schoolYear): RedirectResponse
    {
        $this->academicService->setActiveSchoolYear($schoolYear);

        return back()->with('success', "El año escolar '{$schoolYear->name}' ahora está activo.");
    }
}
