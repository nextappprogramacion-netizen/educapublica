<?php

namespace Database\Seeders;

use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. School Year
        $currentYear = SchoolYear::firstOrCreate(
            ['name' => '2026'],
            [
                'starts_at' => '2026-03-01',
                'ends_at' => '2026-12-20',
                'is_active' => true,
            ]
        );

        // 2. Educational Levels
        $inicial = EducationalLevel::firstOrCreate(
            ['code' => 'INI'],
            ['name' => 'Inicial', 'description' => 'Nivel de Educación Inicial', 'is_active' => true]
        );

        $primaria = EducationalLevel::firstOrCreate(
            ['code' => 'PRI'],
            ['name' => 'Primaria', 'description' => 'Nivel de Educación Primaria', 'is_active' => true]
        );

        $secundaria = EducationalLevel::firstOrCreate(
            ['code' => 'SEC'],
            ['name' => 'Secundaria', 'description' => 'Nivel de Educación Secundaria', 'is_active' => true]
        );

        // 3. Classrooms
        $classrooms = [
            // Inicial
            ['level_id' => $inicial->id, 'grade' => '3 años', 'section' => 'A'],
            ['level_id' => $inicial->id, 'grade' => '4 años', 'section' => 'A'],
            ['level_id' => $inicial->id, 'grade' => '5 años', 'section' => 'A'],
            // Primaria
            ['level_id' => $primaria->id, 'grade' => '1.º grado', 'section' => 'A'],
            ['level_id' => $primaria->id, 'grade' => '1.º grado', 'section' => 'B'],
            ['level_id' => $primaria->id, 'grade' => '2.º grado', 'section' => 'A'],
            ['level_id' => $primaria->id, 'grade' => '3.º grado', 'section' => 'A'],
            ['level_id' => $primaria->id, 'grade' => '4.º grado', 'section' => 'A'],
            ['level_id' => $primaria->id, 'grade' => '5.º grado', 'section' => 'A'],
            ['level_id' => $primaria->id, 'grade' => '5.º grado', 'section' => 'B'],
            ['level_id' => $primaria->id, 'grade' => '6.º grado', 'section' => 'A'],
            // Secundaria
            ['level_id' => $secundaria->id, 'grade' => '1.º grado', 'section' => 'A'],
            ['level_id' => $secundaria->id, 'grade' => '2.º grado', 'section' => 'A'],
            ['level_id' => $secundaria->id, 'grade' => '3.º grado', 'section' => 'A'],
            ['level_id' => $secundaria->id, 'grade' => '4.º grado', 'section' => 'A'],
            ['level_id' => $secundaria->id, 'grade' => '5.º grado', 'section' => 'A'],
        ];

        foreach ($classrooms as $c) {
            $gradeUpper = mb_strtoupper(trim($c['grade']), 'UTF-8');
            $sectionUpper = mb_strtoupper(trim($c['section']), 'UTF-8');

            Classroom::firstOrCreate(
                [
                    'educational_level_id' => $c['level_id'],
                    'grade' => $gradeUpper,
                    'section' => $sectionUpper,
                ],
                [
                    'description' => "AULA {$gradeUpper} {$sectionUpper}",
                    'is_active' => true,
                ]
            );
        }
    }
}
