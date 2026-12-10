<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Exports\TeacherImportErrorsExport;
use App\Modules\InstitutionalManagement\Exports\TeacherTemplateExport;
use App\Modules\InstitutionalManagement\Models\TeacherImportBatch;
use App\Modules\InstitutionalManagement\Requests\ImportTeachersRequest;
use App\Modules\InstitutionalManagement\Services\TeacherImportService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherImportController extends Controller
{
    public function __construct(
        private TenantContext $context,
        private TenantPermissions $permissions,
        protected TeacherImportService $importService,
    ) {}

    private function authorizeImport(): void
    {
        $user = request()->user();
        abort_unless($user && $this->permissions->allows($user, 'institutional.teachers.import'), 403);
    }

    /**
     * Display the teacher import wizard page with recent batches.
     */
    public function index(): Response
    {
        $this->authorizeImport();

        $batches = TeacherImportBatch::where('institution_id', $this->context->idOrFail())->with('importedBy')
            ->latest()
            ->take(10)
            ->get();

        return Inertia::render('institutional/teachers/Import', [
            'batches' => $batches,
        ]);
    }

    /**
     * Download the official Excel import template for teachers.
     */
    public function template(): BinaryFileResponse
    {
        $this->authorizeImport();

        return Excel::download(new TeacherTemplateExport, 'plantilla_importacion_docentes.xlsx');
    }

    /**
     * Upload and preview a teacher import spreadsheet.
     */
    public function preview(ImportTeachersRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $previewData = $this->importService->preview($file);

        return response()->json($previewData);
    }

    /**
     * Confirm and execute teacher import.
     */
    public function confirm(Request $request): JsonResponse
    {
        $this->authorizeImport();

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
            'message' => 'Proceso de importación de docentes finalizado con éxito.',
            'batch' => $batch,
        ]);
    }

    /**
     * Download rejected rows and errors for a specific teacher import batch.
     */
    public function errors(TeacherImportBatch $batch): BinaryFileResponse
    {
        $this->authorizeImport();

        abort_unless((int) $batch->institution_id === $this->context->idOrFail(), 404);

        $fileName = 'errores_docentes_lote_'.$batch->id.'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new TeacherImportErrorsExport($batch), $fileName);
    }
}
