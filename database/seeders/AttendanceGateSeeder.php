<?php

namespace Database\Seeders;

use App\Modules\Attendance\Models\AttendanceGate;
use Illuminate\Database\Seeder;

class AttendanceGateSeeder extends Seeder
{
    public function run(): void
    {
        $gates = [
            [
                'name' => 'Puerta Principal - Acceso Peatonal',
                'code' => 'GATE-01',
                'location' => 'Entrada Principal - Av. Los Álamos 123',
                'is_active' => true,
            ],
            [
                'name' => 'Puerta Secundaria - Nivel Primaria',
                'code' => 'GATE-02',
                'location' => 'Patio Este - Jr. Las Flores s/n',
                'is_active' => true,
            ],
            [
                'name' => 'Puerta 3 - Acceso Vehicular / Estacionamiento',
                'code' => 'GATE-03',
                'location' => 'Entrada Trasera - Calle El Sol',
                'is_active' => true,
            ],
        ];

        foreach ($gates as $gateData) {
            AttendanceGate::firstOrCreate(
                ['code' => $gateData['code']],
                $gateData
            );
        }
    }
}
