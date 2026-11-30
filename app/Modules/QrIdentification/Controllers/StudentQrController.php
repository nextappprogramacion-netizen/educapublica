<?php

namespace App\Modules\QrIdentification\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Actions\RegenerateStudentQr;
use App\Modules\QrIdentification\Actions\RevokeStudentQr;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Requests\GenerateStudentQrRequest;
use App\Modules\QrIdentification\Requests\RegenerateStudentQrRequest;
use App\Modules\QrIdentification\Requests\RevokeStudentQrRequest;
use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudentQrController extends Controller
{
    public function __construct(
        protected StudentCardService $cardService
    ) {}

    /**
     * Display listing of students with their QR identification status and metrics.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StudentQrCode::class);

        $filters = $request->only([
            'search',
            'code',
            'educational_level_id',
            'school_shift_id',
            'classroom_id',
            'school_year_id',
            'qr_status',
        ]);

        $query = Student::query()
            ->with([
                'currentEnrollment.classroom.educationalLevel',
                'currentEnrollment.classroom.shift',
                'currentEnrollment.schoolYear',
                'activeQrCode',
            ])
            ->where('status', StudentStatus::Active);

        if (! empty($filters['search'])) {
            $search = mb_strtoupper(trim($filters['search']), 'UTF-8');
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['code'])) {
            $query->where('code', mb_strtoupper(trim($filters['code']), 'UTF-8'));
        }

        if (! empty($filters['classroom_id']) || ! empty($filters['educational_level_id']) || ! empty($filters['school_shift_id']) || ! empty($filters['school_year_id'])) {
            $query->whereHas('enrollments', function ($q) use ($filters) {
                $q->where('status', 'ACTIVE');

                if (! empty($filters['school_year_id'])) {
                    $q->where('school_year_id', $filters['school_year_id']);
                }

                if (! empty($filters['classroom_id'])) {
                    $q->where('classroom_id', $filters['classroom_id']);
                }

                if (! empty($filters['educational_level_id']) || ! empty($filters['school_shift_id'])) {
                    $q->whereHas('classroom', function ($cq) use ($filters) {
                        if (! empty($filters['educational_level_id'])) {
                            $cq->where('educational_level_id', $filters['educational_level_id']);
                        }
                        if (! empty($filters['school_shift_id'])) {
                            $cq->where('school_shift_id', (int) $filters['school_shift_id']);
                        }
                    });
                }
            });
        }

        if (! empty($filters['qr_status'])) {
            match ($filters['qr_status']) {
                'WITH_QR' => $query->whereHas('activeQrCode'),
                'WITHOUT_QR' => $query->whereDoesntHave('activeQrCode'),
                'REVOKED' => $query->whereHas('qrCodes', fn ($q) => $q->where('status', QrCodeStatus::REVOKED->value))
                    ->whereDoesntHave('activeQrCode'),
                default => null,
            };
        }

        $perPage = max(5, min(50, (int) $request->integer('per_page', 15)));

        $students = $query->orderBy('last_name')->orderBy('first_name')->paginate($perPage)->withQueryString();

        // Metrics for summary cards
        $activeYear = SchoolYear::where('is_active', true)->first();
        $totalActiveStudents = Student::where('status', StudentStatus::Active)->count();
        $studentsWithActiveQr = Student::where('status', StudentStatus::Active)->whereHas('activeQrCode')->count();
        $studentsWithoutQr = $totalActiveStudents - $studentsWithActiveQr;
        $revokedQrCount = StudentQrCode::where('status', QrCodeStatus::REVOKED)->count();

        // Recent issuances (last 5)
        $recentIssuances = StudentQrCode::with(['student.currentEnrollment.classroom', 'creator'])
            ->latest('issued_at')
            ->limit(5)
            ->get();

        // Form data for filter dropdowns
        $formData = [
            'levels' => EducationalLevel::where('is_active', true)->orderBy('id')->get(),
            'shifts' => SchoolShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'code', 'start_time', 'end_time']),
            'classrooms' => Classroom::with(['educationalLevel', 'shift:id,name,code,start_time,end_time'])->where('is_active', true)->orderBy('grade')->orderBy('section')->get(),
            'schoolYears' => SchoolYear::orderByDesc('starts_at')->get(),
            'activeYear' => $activeYear,
        ];

        return Inertia::render('qr/Index', [
            'students' => $students,
            'filters' => [
                ...$filters,
                'per_page' => $perPage,
            ],
            'formData' => $formData,
            'metrics' => [
                'total_students' => $totalActiveStudents,
                'with_active_qr' => $studentsWithActiveQr,
                'without_qr' => $studentsWithoutQr,
                'revoked_count' => $revokedQrCount,
            ],
            'recentIssuances' => $recentIssuances,
            'issuedQr' => session('issued_qr'),
        ]);
    }

    /**
     * Show student QR identification details, active card preview and revocation history.
     */
    public function show(Student $student): Response
    {
        Gate::authorize('view', StudentQrCode::class);

        $student->load([
            'currentEnrollment.classroom.educationalLevel',
            'currentEnrollment.classroom.shift',
            'currentEnrollment.schoolYear',
            'qrCodes.creator',
            'qrCodes.revoker',
            'activeQrCode',
        ]);

        $cardData = $student->hasActiveQr() ? $this->cardService->getCardData($student) : null;

        return Inertia::render('qr/Show', [
            'student' => $student,
            'card' => $cardData,
            'issuedQr' => session('issued_qr'),
        ]);
    }

    /**
     * Generate individual QR identification.
     */
    public function generate(Student $student, GenerateStudentQrRequest $request, GenerateStudentQr $action): RedirectResponse
    {
        $result = $action->execute($student, $request->user());

        return redirect()->back()
            ->with('success', "Identificación QR generada exitosamente para el alumno {$student->full_name}.")
            ->with('issued_qr', [
                'student_id' => $student->id,
                'student_name' => $student->full_name,
                'qr_data_uri' => $result['qrDataUri'],
                'issued_at' => $result['qrCode']->issued_at->toIso8601String(),
            ]);
    }

    /**
     * Revoke active QR code.
     */
    public function revoke(Student $student, RevokeStudentQrRequest $request, RevokeStudentQr $action): RedirectResponse
    {
        /** @var StudentQrCode|null $activeQr */
        $activeQr = $student->activeQrCode;

        if (! $activeQr) {
            return redirect()->back()->with('error', 'El alumno no cuenta con una identificación QR activa para revocar.');
        }

        $action->execute($activeQr, $request->validated('reason'), $request->user());

        return redirect()->back()
            ->with('success', "Identificación QR del alumno {$student->full_name} revocada exitosamente.");
    }

    /**
     * Regenerate QR identification (atomically revokes previous and creates new).
     */
    public function regenerate(Student $student, RegenerateStudentQrRequest $request, RegenerateStudentQr $action): RedirectResponse
    {
        $result = $action->execute($student, $request->validated('reason'), $request->user());

        return redirect()->back()
            ->with('success', "Identificación QR regenerada exitosamente para el alumno {$student->full_name}. El código QR anterior ha sido invalidado permanentemente.")
            ->with('issued_qr', [
                'student_id' => $student->id,
                'student_name' => $student->full_name,
                'qr_data_uri' => $result['qrDataUri'],
                'issued_at' => $result['qrCode']->issued_at->toIso8601String(),
            ]);
    }

    /**
     * Display complete audit history of all QR issuances and revocations.
     */
    public function history(Request $request): Response
    {
        Gate::authorize('history', StudentQrCode::class);

        $filters = $request->only(['search', 'status', 'school_shift_id', 'from_date', 'to_date']);

        $query = StudentQrCode::query()
            ->with([
                'student.currentEnrollment.classroom.educationalLevel',
                'student.currentEnrollment.classroom.shift',
                'creator',
                'revoker',
            ])
            ->latest('issued_at');

        if (! empty($filters['search'])) {
            $search = mb_strtoupper(trim($filters['search']), 'UTF-8');
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['school_shift_id'])) {
            $shiftId = (int) $filters['school_shift_id'];
            $query->whereHas('student.enrollments', function ($eq) use ($shiftId) {
                $eq->where('status', 'ACTIVE')
                    ->whereHas('classroom', fn ($cq) => $cq->where('school_shift_id', $shiftId));
            });
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('issued_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('issued_at', '<=', $filters['to_date']);
        }

        $records = $query->paginate(20)->withQueryString();

        return Inertia::render('qr/History', [
            'records' => $records,
            'filters' => $filters,
            'shifts' => SchoolShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'code']),
        ]);
    }
}
