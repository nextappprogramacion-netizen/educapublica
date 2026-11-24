<?php

namespace App\Modules\Students\Exports;

use App\Modules\Students\Models\StudentImportBatch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentImportErrorsExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(
        protected StudentImportBatch $batch
    ) {}

    public function collection(): Collection
    {
        $errors = $this->batch->errors_data ?? [];

        return collect($errors)->map(function ($item) {
            $row = $item['row_data'] ?? [];

            return [
                'fila' => $item['row'] ?? '',
                'error' => implode(' | ', (array) ($item['errors'] ?? [])),
                'codigo' => $row['codigo'] ?? '',
                'nombres' => $row['nombres'] ?? '',
                'apellidos' => $row['apellidos'] ?? '',
                'numero_documento' => $row['numero_documento'] ?? '',
                'nivel' => $row['nivel'] ?? '',
                'grado' => $row['grado'] ?? '',
                'seccion' => $row['seccion'] ?? '',
                'anio_escolar' => $row['anio_escolar'] ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Fila',
            'Errores',
            'Código',
            'Nombres',
            'Apellidos',
            'N.° Documento',
            'Nivel',
            'Grado',
            'Sección',
            'Año Escolar',
        ];
    }
}
