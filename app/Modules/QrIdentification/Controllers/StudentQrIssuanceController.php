<?php

namespace App\Modules\QrIdentification\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Enums\BatchStatus;
use App\Modules\QrIdentification\Jobs\GenerateStudentCardsJob;
use App\Modules\QrIdentification\Models\QrIssuanceBatch;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Requests\BulkIssueQrRequest;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudentQrIssuanceController extends Controller
{
    /**
     * Show the bulk issuance wizard page.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('generateBulk', StudentQrCode::class);

        $formData = [
            'levels' => EducationalLevel::where('is_active', true)->orderBy('id')->get(),
            'shifts' => SchoolShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'code', 'start_time', 'end_time']),
            'classrooms' => Classroom::with(['educationalLevel', 'shift:id,name,code,start_time,end_time'])->where('is_active', true)->orderBy('grade')->orderBy('section')->get(),
            'schoolYears' => SchoolYear::orderByDesc('starts_at')->get(),
            'activeYear' => SchoolYear::where('is_active', true)->first(),
        ];

        return Inertia::render('qr/BulkIssue', [
            'formData' => $formData,
        ]);
    }

    /**
     * Query eligible students for preview in the bulk issuance wizard.
     */
    public function candidates(Request $request): JsonResponse
    {
        Gate::authorize('generateBulk', StudentQrCode::class);

        $query = Student::query()
            ->with(['currentEnrollment.classroom.educationalLevel', 'currentEnrollment.classroom.shift', 'activeQrCode'])
            ->where('status', StudentStatus::Active);

        if ($request->filled('classroom_id') || $request->filled('educational_level_id') || $request->filled('school_shift_id') || $request->filled('school_year_id')) {
            $query->whereHas('enrollments', function ($q) use ($request) {
                $q->where('status', 'ACTIVE');

                if ($request->filled('school_year_id')) {
                    $q->where('school_year_id', $request->school_year_id);
                }

                if ($request->filled('classroom_id')) {
                    $q->where('classroom_id', $request->classroom_id);
                }

                if ($request->filled('educational_level_id') || $request->filled('school_shift_id')) {
                    $q->whereHas('classroom', function ($cq) use ($request) {
                        if ($request->filled('educational_level_id')) {
                            $cq->where('educational_level_id', $request->educational_level_id);
                        }
                        if ($request->filled('school_shift_id')) {
                            $cq->where('school_shift_id', (int) $request->school_shift_id);
                        }
                    });
                }
            });
        }

        $allStudents = $query->orderBy('last_name')->orderBy('first_name')->get();

        $withoutQr = $allStudents->filter(fn (Student $s) => ! $s->activeQrCode);
        $withActiveQr = $allStudents->filter(fn (Student $s) => (bool) $s->activeQrCode);

        return response()->json([
            'total_selected' => $allStudents->count(),
            'without_qr_count' => $withoutQr->count(),
            'with_active_qr_count' => $withActiveQr->count(),
            'eligible_students' => $withoutQr->map(fn (Student $s) => [
                'id' => $s->id,
                'code' => $s->code,
                'full_name' => $s->full_name,
                'classroom_name' => $s->currentEnrollment?->classroom->full_name ?? 'Sin aula',
                'shift_name' => $s->currentEnrollment?->classroom?->shift?->name,
                'photo_url' => $s->photo_url,
                'has_photo' => ! empty($s->photo_path),
            ])->values(),
        ]);
    }

    /**
     * Process bulk QR issuance.
     */
    public function bulkIssue(BulkIssueQrRequest $request, GenerateStudentQr $generateAction): RedirectResponse
    {
        $studentIds = array_values(array_unique(array_map('intval', $request->input('student_ids', []))));

        if (empty($studentIds)) {
            // Auto-resolve students from classroom/level/year filters if no manual selection
            $query = Student::query()->where('status', StudentStatus::Active)->whereDoesntHave('activeQrCode');

            if ($request->filled('classroom_id') || $request->filled('educational_level_id') || $request->filled('school_shift_id') || $request->filled('school_year_id')) {
                $query->whereHas('enrollments', function ($q) use ($request) {
                    $q->where('status', 'ACTIVE');

                    if ($request->filled('school_year_id')) {
                        $q->where('school_year_id', $request->school_year_id);
                    }

                    if ($request->filled('classroom_id')) {
                        $q->where('classroom_id', $request->classroom_id);
                    }

                    if ($request->filled('educational_level_id') || $request->filled('school_shift_id')) {
                        $q->whereHas('classroom', function ($cq) use ($request) {
                            if ($request->filled('educational_level_id')) {
                                $cq->where('educational_level_id', $request->educational_level_id);
                            }
                            if ($request->filled('school_shift_id')) {
                                $cq->where('school_shift_id', (int) $request->school_shift_id);
                            }
                        });
                    }
                });
            }

            $studentIds = $query->pluck('id')->toArray();
        }

        if (empty($studentIds)) {
            return redirect()->back()->with('error', 'No se encontraron alumnos elegibles sin código QR activo para emitir.');
        }

        $batchName = $request->input('batch_name') ?: 'Emisión Masiva - '.now()->format('d/m/Y H:i');

        $batch = QrIssuanceBatch::create([
            'name' => $batchName,
            'total_students' => count($studentIds),
            'successful_count' => 0,
            'failed_count' => 0,
            'status' => BatchStatus::PENDING,
            'created_by' => $request->user()?->id,
        ]);

        // Process directly or via queue:
        // For synchronous responsiveness when <= 50 students, process immediately
        if (count($studentIds) <= 50) {
            $job = new GenerateStudentCardsJob($batch, $studentIds, $request->user()?->id);
            $job->handle($generateAction);

            return redirect()->route('qr.batches.show', $batch)
                ->with('success', "Proceso de emisión completado: {$batch->successful_count} identificaciones emitidas.");
        }

        // For large sets, dispatch to queue
        GenerateStudentCardsJob::dispatch($batch, $studentIds, $request->user()?->id);

        return redirect()->route('qr.batches.show', $batch)
            ->with('success', 'El lote de emisión masiva ha sido puesto en cola para su procesamiento.');
    }

    /**
     * List issuance batches.
     */
    public function batches(Request $request): Response
    {
        Gate::authorize('generateBulk', StudentQrCode::class);

        $batches = QrIssuanceBatch::with('creator')
            ->latest()
            ->paginate(15);

        return Inertia::render('qr/Batches', [
            'batches' => $batches,
        ]);
    }

    /**
     * Show single batch details and progress.
     */
    public function showBatch(QrIssuanceBatch $batch): Response
    {
        Gate::authorize('generateBulk', StudentQrCode::class);

        $batch->load('creator');

        return Inertia::render('qr/BatchDetail', [
            'batch' => $batch,
        ]);
    }
}
