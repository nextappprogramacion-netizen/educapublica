<?php

namespace App\Modules\AttendanceRegister\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\AttendanceRegister\Requests\ReviewAttendanceJustificationRequest;
use App\Modules\AttendanceRegister\Requests\StoreAttendanceJustificationRequest;
use App\Modules\AttendanceRegister\Services\AttendanceJustificationService;
use App\Modules\AttendanceRegister\Services\AttendanceQueryService;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceJustificationController extends Controller
{
    public function __construct(
        protected AttendanceJustificationService $justificationService,
        protected AttendanceQueryService $queryService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('view', AttendanceJustification::class);

        $filters = $request->only([
            'school_year_id',
            'status',
            'justification_type',
            'date_from',
            'date_to',
            'classroom_id',
            'search',
            'per_page',
        ]);

        $perPage = max(5, min(50, (int) $request->integer('per_page', 20)));
        $schoolYear = $this->queryService->resolveSchoolYear(
            $request->filled('school_year_id') ? (int) $request->query('school_year_id') : null
        );

        $justifications = $this->justificationService->paginate($filters, $perPage);

        $students = Student::where('status', StudentStatus::Active)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(500)
            ->get(['id', 'code', 'first_name', 'last_name', 'document_number']);

        return Inertia::render('attendance-register/Justifications', [
            'justifications' => $justifications,
            'filters' => $filters,
            'catalogs' => $this->queryService->getFilterCatalogs($schoolYear),
            'students' => $students,
            'typeOptions' => array_map(
                fn (AttendanceJustificationType $t): array => ['value' => $t->value, 'label' => $t->label()],
                AttendanceJustificationType::cases()
            ),
            'statusOptions' => array_map(
                fn (AttendanceJustificationStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                AttendanceJustificationStatus::cases()
            ),
            'permissions' => [
                'canCreate' => Gate::allows('createJustification', AttendanceJustification::class),
                'canApprove' => Gate::allows('approveJustification', AttendanceJustification::class),
                'canReject' => Gate::allows('rejectJustification', AttendanceJustification::class),
                'canViewStudent' => Gate::allows('viewStudent', AttendanceIncident::class),
            ],
        ]);
    }

    public function store(StoreAttendanceJustificationRequest $request): RedirectResponse
    {
        Gate::authorize('createJustification', AttendanceJustification::class);

        $this->justificationService->create(
            data: $request->safe()->except('document'),
            document: $request->file('document'),
            actor: $request->user()
        );

        return back()->with('success', 'Solicitud de justificación registrada en estado Pendiente.');
    }

    public function approve(ReviewAttendanceJustificationRequest $request, AttendanceJustification $justification): RedirectResponse
    {
        Gate::authorize('approveJustification', AttendanceJustification::class);

        try {
            $this->justificationService->approve(
                justification: $justification,
                reviewNotes: $request->validated('review_notes'),
                reviewer: $request->user()
            );

            return back()->with('success', 'Justificación aprobada correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()
                ->withErrors(['review_notes' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }

    public function reject(ReviewAttendanceJustificationRequest $request, AttendanceJustification $justification): RedirectResponse
    {
        Gate::authorize('rejectJustification', AttendanceJustification::class);

        try {
            $this->justificationService->reject(
                justification: $justification,
                reviewNotes: (string) $request->validated('review_notes'),
                reviewer: $request->user()
            );

            return back()->with('success', 'Justificación rechazada correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()
                ->withErrors(['review_notes' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }

    public function downloadDocument(AttendanceJustification $justification): StreamedResponse
    {
        Gate::authorize('view', AttendanceJustification::class);

        if (! $justification->document_path || ! Storage::disk('local')->exists($justification->document_path)) {
            abort(404, 'El documento de sustento no existe.');
        }

        return Storage::disk('local')->download(
            $justification->document_path,
            $justification->document_name ?? basename($justification->document_path)
        );
    }
}
