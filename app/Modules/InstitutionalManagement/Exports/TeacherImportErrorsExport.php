<?php

namespace App\Modules\InstitutionalManagement\Exports;

use App\Modules\InstitutionalManagement\Models\TeacherImportBatch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TeacherImportErrorsExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(
        protected TeacherImportBatch $batch,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function collection(): Collection
    {
        $errors = $this->batch->errors_data ?? [];

        return collect($errors)->map(function (array $item): array {
            $row = $item['row_data'] ?? [];

            return [
                'fila' => $item['row'] ?? '',
                'error' => implode(' | ', (array) ($item['errors'] ?? [])),
                'codigo' => $row['codigo'] ?? '',
                'nombres' => $row['nombres'] ?? '',
                'apellidos' => $row['apellidos'] ?? '',
                'tipo_documento' => $row['tipo_documento'] ?? '',
                'numero_documento' => $row['numero_documento'] ?? '',
                'especialidad' => $row['especialidad'] ?? '',
                'nivel' => $row['nivel'] ?? '',
                'turno' => $row['turno'] ?? '',
                'tipo_contrato' => $row['tipo_contrato'] ?? '',
                'email' => $row['email'] ?? '',
            ];
        });
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Fila',
            'Errores',
            'Código',
            'Nombres',
            'Apellidos',
            'Tipo Doc.',
            'N.° Documento',
            'Especialidad',
            'Nivel',
            'Turno',
            'Tipo Contrato',
            'Email',
        ];
    }
}
