<?php

namespace App\Modules\QrIdentification\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\QrIdentification\Exports\StudentCardsPdf;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StudentQrPrintController extends Controller
{
    public function __construct(
        protected StudentCardService $cardService
    ) {}

    /**
     * View institutional student card on screen with print controls.
     */
    public function card(Student $student): Response|RedirectResponse
    {
        Gate::authorize('print', StudentQrCode::class);

        if ($student->status !== StudentStatus::Active) {
            return redirect()->route('qr.show', $student)
                ->with('error', 'Solo se puede visualizar el carnet de alumnos en estado ACTIVO.');
        }

        if (! $student->hasActiveQr()) {
            return redirect()->route('qr.show', $student)
                ->with('error', 'El alumno no tiene una identificación QR activa para visualizar el carnet.');
        }

        $card = $this->cardService->getCardData($student);

        return Inertia::render('qr/PrintPreview', [
            'card' => $card,
            'student' => $student,
        ]);
    }

    /**
     * Download individual student card PDF.
     */
    public function individualPdf(Student $student): SymfonyResponse|RedirectResponse
    {
        Gate::authorize('download', StudentQrCode::class);

        if ($student->status !== StudentStatus::Active) {
            return redirect()->route('qr.show', $student)
                ->with('error', 'Solo se puede descargar el carnet de alumnos en estado ACTIVO.');
        }

        if (! $student->hasActiveQr()) {
            return redirect()->route('qr.show', $student)
                ->with('error', 'El alumno no tiene una identificación QR activa para descargar el carnet.');
        }

        $pdf = $this->cardService->renderIndividualPdf($student);

        return $pdf->download("carnet-{$student->code}.pdf");
    }

    /**
     * Export multiple student cards in PDF.
     */
    public function exportCards(Request $request): SymfonyResponse|RedirectResponse
    {
        Gate::authorize('download', StudentQrCode::class);

        $query = Student::query()
            ->with([
                'currentEnrollment.classroom.educationalLevel',
                'currentEnrollment.classroom.shift',
                'currentEnrollment.schoolYear',
                'activeQrCode',
            ])
            ->where('status', StudentStatus::Active)
            ->whereHas('activeQrCode');

        if ($request->filled('student_ids')) {
            $ids = is_array($request->student_ids)
                ? $request->student_ids
                : explode(',', (string) $request->student_ids);
            $query->whereIn('id', array_map('intval', $ids));
        } elseif ($request->filled('classroom_id') || $request->filled('educational_level_id') || $request->filled('school_shift_id') || $request->filled('school_year_id')) {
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

        $students = $query->orderBy('last_name')->orderBy('first_name')->get();

        if ($students->isEmpty()) {
            return redirect()->back()
                ->with('error', 'No se encontraron alumnos con código QR activo para el filtro seleccionado.');
        }

        $exporter = new StudentCardsPdf($students, $this->cardService);

        $filename = 'carnets-escolares-'.now()->format('Ymd_His').'.pdf';

        return $exporter->download($filename);
    }
}
