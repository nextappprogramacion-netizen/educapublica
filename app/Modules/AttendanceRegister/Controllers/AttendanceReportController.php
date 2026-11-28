<?php

namespace App\Modules\AttendanceRegister\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttendanceRegister\Exports\AttendanceReportExport;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Services\AttendanceQueryService;
use App\Modules\AttendanceRegister\Services\AttendanceReportService;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AttendanceReportController extends Controller
{
    public function __construct(
        protected AttendanceReportService $reportService,
        protected AttendanceQueryService $queryService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('reports', AttendanceIncident::class);

        $reportType = (string) $request->query('report_type', 'daily');
        $filters = $request->only([
            'report_type',
            'school_year_id',
            'date',
            'month',
            'period_type',
            'date_from',
            'date_to',
            'educational_level_id',
            'classroom_id',
            'grade',
            'section',
            'shift_id',
            'attendance_status',
            'student_id',
            'search',
        ]);

        $schoolYear = $this->queryService->resolveSchoolYear(
            $request->filled('school_year_id') ? (int) $request->query('school_year_id') : null
        );

        $report = $this->reportService->generateReport($reportType, $filters);

        $students = Student::where('status', StudentStatus::Active)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(500)
            ->get(['id', 'code', 'first_name', 'last_name']);

        return Inertia::render('attendance-register/Reports', [
            'report' => $report,
            'filters' => [
                ...$filters,
                'report_type' => $reportType,
            ],
            'catalogs' => $this->queryService->getFilterCatalogs($schoolYear),
            'students' => $students,
            'permissions' => [
                'canExport' => Gate::allows('export', AttendanceIncident::class),
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse|HttpResponse
    {
        Gate::authorize('export', AttendanceIncident::class);

        $reportType = (string) $request->query('report_type', 'daily');
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = $request->query();

        $report = $this->reportService->generateReport($reportType, $filters);
        $timestamp = now('America/Lima')->format('Ymd_His');

        if ($format === 'pdf') {
            $institutionName = Institution::current()?->name ?? config('app.name', 'Institución Educativa');

            $pdf = Pdf::loadView('pdf.attendance-report', [
                'report' => $report,
                'institutionName' => $institutionName,
                'generatedAt' => now('America/Lima')->format('d/m/Y H:i:s'),
            ])->setPaper('a4', 'landscape');

            return $pdf->download("reporte_asistencia_{$reportType}_{$timestamp}.pdf");
        }

        $export = new AttendanceReportExport(
            $report['headings'],
            collect($report['rows'])
        );

        if ($format === 'csv') {
            return Excel::download(
                $export,
                "reporte_asistencia_{$reportType}_{$timestamp}.csv",
                ExcelFormat::CSV
            );
        }

        return Excel::download(
            $export,
            "reporte_asistencia_{$reportType}_{$timestamp}.xlsx",
            ExcelFormat::XLSX
        );
    }
}
