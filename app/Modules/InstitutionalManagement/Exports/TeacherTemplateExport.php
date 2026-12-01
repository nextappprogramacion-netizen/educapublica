<?php

namespace App\Modules\InstitutionalManagement\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TeacherTemplateExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    /**
     * @return Collection<int, array<string, string>>
     */
    public function collection(): Collection
    {
        return collect([
            [
                'codigo' => 'ESC-104001',
                'titulo' => 'LIC.',
                'nombres' => 'María Elena',
                'apellidos' => 'Quispe Mamani',
                'tipo_documento' => 'DNI',
                'numero_documento' => '41258963',
                'especialidad' => 'Matemática',
                'sub_especialidad' => 'Álgebra y Geometría',
                'nivel' => 'Secundaria',
                'turno' => 'Mañana',
                'tipo_contrato' => 'NOMBRADO',
                'codigo_plaza' => 'PZ-2026-0142',
                'cppe' => 'CPPE-089124',
                'telefono' => '987654321',
                'email' => 'maria.quispe@colegio.edu.pe',
                'fecha_ingreso' => '2020-03-01',
                'horas_maximas' => '30',
                'estado' => 'ACTIVE',
                'observaciones' => 'Docente nombrada de matemática',
            ],
            [
                'codigo' => 'ESC-104002',
                'titulo' => 'PROF.',
                'nombres' => 'Carlos Alberto',
                'apellidos' => 'Mendoza Ríos',
                'tipo_documento' => 'DNI',
                'numero_documento' => '42879120',
                'especialidad' => 'Comunicación',
                'sub_especialidad' => 'Comprensión Lectora',
                'nivel' => 'Primaria',
                'turno' => 'Mañana',
                'tipo_contrato' => 'CONTRATADO',
                'codigo_plaza' => 'PZ-2026-0189',
                'cppe' => 'CPPE-091340',
                'telefono' => '912345678',
                'email' => 'carlos.mendoza@colegio.edu.pe',
                'fecha_ingreso' => '2024-03-01',
                'horas_maximas' => '30',
                'estado' => 'ACTIVE',
                'observaciones' => '',
            ],
            [
                'codigo' => '',
                'titulo' => 'MG.',
                'nombres' => 'Lucía Fernanda',
                'apellidos' => 'Vega Salazar',
                'tipo_documento' => 'DNI',
                'numero_documento' => '45901234',
                'especialidad' => 'Ciencia y Tecnología',
                'sub_especialidad' => 'Biología y Química',
                'nivel' => 'Secundaria',
                'turno' => 'Tarde',
                'tipo_contrato' => 'DESTACADO',
                'codigo_plaza' => '',
                'cppe' => '',
                'telefono' => '998877665',
                'email' => 'lucia.vega@colegio.edu.pe',
                'fecha_ingreso' => '2025-03-03',
                'horas_maximas' => '24',
                'estado' => 'ACTIVE',
                'observaciones' => 'Código autogenerado si se deja en blanco',
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'codigo',
            'titulo',
            'nombres',
            'apellidos',
            'tipo_documento',
            'numero_documento',
            'especialidad',
            'sub_especialidad',
            'nivel',
            'turno',
            'tipo_contrato',
            'codigo_plaza',
            'cppe',
            'telefono',
            'email',
            'fecha_ingreso',
            'horas_maximas',
            'estado',
            'observaciones',
        ];
    }
}
