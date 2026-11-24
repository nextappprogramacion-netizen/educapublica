<?php

namespace App\Modules\Students\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentTemplateExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function collection(): Collection
    {
        return collect([
            [
                'codigo' => 'ALU-2026-00001',
                'nombres' => 'Juan Carlos',
                'apellidos' => 'Pérez Gómez',
                'tipo_documento' => 'DNI',
                'numero_documento' => '74839201',
                'fecha_nacimiento' => '2015-05-14',
                'sexo' => 'MALE',
                'direccion' => 'Av. Los Próceres 123',
                'telefono' => '987654321',
                'email' => 'juan.perez@example.com',
                'nivel' => 'Primaria',
                'grado' => '1.º grado',
                'seccion' => 'A',
                'anio_escolar' => '2026',
                'apoderado_nombre' => 'Carlos Pérez Luna',
                'apoderado_parentesco' => 'Padre',
                'apoderado_telefono' => '987112233',
                'apoderado_documento' => '10293847',
                'apoderado_email' => 'padre.perez@example.com',
            ],
            [
                'codigo' => 'ALU-2026-00002',
                'nombres' => 'María Elena',
                'apellidos' => 'Flores Vega',
                'tipo_documento' => 'DNI',
                'numero_documento' => '71928374',
                'fecha_nacimiento' => '2014-08-22',
                'sexo' => 'FEMALE',
                'direccion' => 'Calle Las Flores 456',
                'telefono' => '912345678',
                'email' => 'maria.flores@example.com',
                'nivel' => 'Primaria',
                'grado' => '2.º grado',
                'seccion' => 'A',
                'anio_escolar' => '2026',
                'apoderado_nombre' => 'Rosa Vega Salas',
                'apoderado_parentesco' => 'Madre',
                'apoderado_telefono' => '912998877',
                'apoderado_documento' => '09182736',
                'apoderado_email' => 'rosa.vega@example.com',
            ],
            [
                'codigo' => '', // Auto-generado si se deja en blanco
                'nombres' => 'Carlos Andrés',
                'apellidos' => 'Mendoza Ramos',
                'tipo_documento' => 'DNI',
                'numero_documento' => '76543210',
                'fecha_nacimiento' => '2012-03-10',
                'sexo' => 'MALE',
                'direccion' => 'Jr. Huancavelica 789',
                'telefono' => '998877665',
                'email' => 'carlos.mendoza@example.com',
                'nivel' => 'Secundaria',
                'grado' => '1.º grado',
                'seccion' => 'A',
                'anio_escolar' => '2026',
                'apoderado_nombre' => 'Luis Mendoza Castro',
                'apoderado_parentesco' => 'Padre',
                'apoderado_telefono' => '998112244',
                'apoderado_documento' => '08765432',
                'apoderado_email' => '',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'codigo',
            'nombres',
            'apellidos',
            'tipo_documento',
            'numero_documento',
            'fecha_nacimiento',
            'sexo',
            'direccion',
            'telefono',
            'email',
            'nivel',
            'grado',
            'seccion',
            'anio_escolar',
            'apoderado_nombre',
            'apoderado_parentesco',
            'apoderado_telefono',
            'apoderado_documento',
            'apoderado_email',
        ];
    }
}
