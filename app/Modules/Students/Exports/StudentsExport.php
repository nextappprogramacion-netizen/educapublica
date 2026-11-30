<?php

namespace App\Modules\Students\Exports;

use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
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
        protected array $filters = []
    ) {}

    public function collection(): Collection
    {
        $query = Student::query()
            ->with([
                'currentEnrollment.classroom.educationalLevel',
                'currentEnrollment.classroom.shift',
                'currentEnrollment.schoolYear',
            ]);

        if (! empty($this->filters['search'])) {
            $search = trim($this->filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ILIKE', "%{$search}%")
                    ->orWhere('document_number', 'ILIKE', "%{$search}%")
                    ->orWhere('first_name', 'ILIKE', "%{$search}%")
                    ->orWhere('last_name', 'ILIKE', "%{$search}%");
            });
        }

        if (! empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (! empty($this->filters['educational_level_id']) || ! empty($this->filters['classroom_id']) || ! empty($this->filters['school_year_id']) || ! empty($this->filters['school_shift_id'])) {
            $query->whereHas('enrollments', function ($eq) {
                if (! empty($this->filters['school_year_id'])) {
                    $eq->where('school_year_id', $this->filters['school_year_id']);
                }
                if (! empty($this->filters['classroom_id'])) {
                    $eq->where('classroom_id', $this->filters['classroom_id']);
                }
                if (! empty($this->filters['educational_level_id']) || ! empty($this->filters['school_shift_id'])) {
                    $eq->whereHas('classroom', function ($cq) {
                        if (! empty($this->filters['educational_level_id'])) {
                            $cq->where('educational_level_id', $this->filters['educational_level_id']);
                        }
                        if (! empty($this->filters['school_shift_id'])) {
                            $cq->where('school_shift_id', (int) $this->filters['school_shift_id']);
                        }
                    });
                }
            });
        }

        return $query->orderBy('last_name')->orderBy('first_name')->get();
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
