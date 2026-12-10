<?php

namespace App\Modules\Students\Exports;

use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\StudentService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        protected array $filters,
        protected int $institutionId,
    ) {}

    public function collection(): Collection
    {
        $service = app(StudentService::class);
        $students = $service->searchStudents($this->filters, $this->institutionId, includePastEnrollments: true)->get();
        $service->loadDirectoryEnrollments($students, $this->institutionId);

        return $students;
    }

    public function headings(): array
    {
        return [
            'Código',
            'Apellidos',
            'Nombres',
            'Tipo Documento',
            'Número Documento',
            'Fecha Nacimiento',
            'Sexo',
            'Nivel Educativo',
            'Grado',
            'Sección',
            'Turno',
            'Año Escolar',
            'Teléfono',
            'Email',
            'Dirección',
            'Apoderado',
            'Parentesco Apoderado',
            'Teléfono Apoderado',
            'Documento Apoderado',
            'Estado',
        ];
    }

    /**
     * @param  Student  $student
     */
    public function map($student): array
    {
        $enrollment = $student->currentEnrollment;
        $classroom = $enrollment?->classroom;
        $level = $classroom?->educationalLevel;
        $schoolYear = $enrollment?->schoolYear;

        return [
            $student->code,
            $student->last_name,
            $student->first_name,
            $student->document_type ?? '',
            $student->document_number ?? '',
            $student->birth_date?->format('Y-m-d') ?? '',
            $student->gender ?? '',
            $level?->name ?? '',
            $classroom?->grade ?? '',
            $classroom?->section ?? '',
            $classroom?->shift?->name ?? '',
            $schoolYear?->name ?? '',
            $student->phone ?? '',
            $student->email ?? '',
            $student->address ?? '',
            $student->guardian_name ?? '',
            $student->guardian_relationship ?? '',
            $student->guardian_phone ?? '',
            $student->guardian_document_number ?? '',
            $student->status instanceof StudentStatus ? $student->status->value : $student->status,
        ];
    }
}
