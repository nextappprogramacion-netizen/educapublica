<?php

namespace App\Modules\Students\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Exports\StudentImportErrorsExport;
use App\Modules\Students\Exports\StudentTemplateExport;
use App\Modules\Students\Models\StudentImportBatch;
use App\Modules\Students\Requests\ImportStudentsRequest;
use App\Modules\Students\Services\StudentImportService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentImportController extends Controller
{
    public function __construct(
        private TenantContext $context,
        private TenantPermissions $permissions,
        protected StudentImportService $importService,
    ) {}

    private function authorizeImport(): void
    {
        $user = request()->user();
        abort_unless($user && $this->permissions->allows($user, 'students.import'), 403);
    }

    /**
     * Display the import wizard page with recent batches.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $this->authorizeImport();
        $institutionId = $this->context->idOrFail();

        if ($request->routeIs('students.import.index')) {
            return redirect()->route('institutional.students.import', $request->query());
        }

        $batches = StudentImportBatch::where('institution_id', $institutionId)
            ->with([
                'importedBy' => fn ($q) => $q->whereIn('users.id', function ($query) use ($institutionId) {
                    $query->select('user_id')->from('institution_user')->where('institution_id', $institutionId);
                }),
            ])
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
        $this->authorizeImport();
        $this->context->idOrFail();

        return Excel::download(new StudentTemplateExport, 'plantilla_importacion_alumnos.xlsx');
    }

    /**
     * Upload and preview Excel file.
     */
    public function preview(ImportStudentsRequest $request): JsonResponse
    {
        $this->authorizeImport();
        $this->context->idOrFail();

        $file = $request->file('file');
        $previewData = $this->importService->preview($file);

        return response()->json($previewData);
    }

    /**
     * Confirm and execute import.
     */
    public function confirm(Request $request): JsonResponse
    {
        $this->authorizeImport();
        $this->context->idOrFail();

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
        $this->authorizeImport();
        abort_unless((int) $batch->institution_id === $this->context->idOrFail(), 404);

        $fileName = 'errores_lote_'.$batch->id.'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new StudentImportErrorsExport($batch), $fileName);
    }
}
