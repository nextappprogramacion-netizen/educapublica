<?php

namespace App\Modules\Students\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Exports\StudentImportErrorsExport;
use App\Modules\Students\Exports\StudentTemplateExport;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentImportBatch;
use App\Modules\Students\Requests\ImportStudentsRequest;
use App\Modules\Students\Services\StudentImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentImportController extends Controller
{
    public function __construct(
        protected StudentImportService $importService
    ) {}

    /**
     * Display the import wizard page with recent batches.
     */
    public function index(): Response
    {
        Gate::authorize('import', Student::class);

        $batches = StudentImportBatch::with('importedBy')
            ->latest()
            ->take(10)
            ->get();

        return Inertia::render('students/Import', [
            'batches' => $batches,
        ]);
    }

    /**
     * Download the official Excel import template.
     */
    public function template(): BinaryFileResponse
    {
        Gate::authorize('import', Student::class);

        return Excel::download(new StudentTemplateExport, 'plantilla_importacion_alumnos.xlsx');
    }

    /**
     * Upload and preview Excel file.
     */
    public function preview(ImportStudentsRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $previewData = $this->importService->preview($file);

        return response()->json($previewData);
    }

    /**
     * Confirm and execute import.
     */
    public function confirm(Request $request): JsonResponse
    {
        Gate::authorize('import', Student::class);

        $request->validate([
            'temp_path' => ['required', 'string'],
            'original_filename' => ['required', 'string'],
        ]);

        $batch = $this->importService->confirm(
            $request->input('temp_path'),
            $request->input('original_filename'),
            $request->user()
        );

        return response()->json([
            'message' => 'Proceso de importación finalizado con éxito.',
            'batch' => $batch,
        ]);
    }

    /**
     * Download rejected rows and errors for a specific batch.
     */
    public function errors(StudentImportBatch $batch): BinaryFileResponse
    {
        Gate::authorize('import', Student::class);

        $fileName = 'errores_lote_'.$batch->id.'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new StudentImportErrorsExport($batch), $fileName);
    }
}
