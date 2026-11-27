<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $year = SchoolYear::where('is_active', true)->first()
            ?? SchoolYear::firstOrCreate(
                ['name' => '2026'],
                ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]
            );

        $admin = User::first() ?? User::factory()->create([
            'name' => 'Profesor Administrador',
            'email' => 'admin@educa.pe',
            'role' => 'admin',
            'permissions' => ['*'],
        ]);

        $classrooms = Classroom::with('educationalLevel')->where('is_active', true)->get();
        if ($classrooms->isEmpty()) {
            $this->call(AcademicStructureSeeder::class);
            $classrooms = Classroom::with('educationalLevel')->where('is_active', true)->get();
        }

        $studentsData = [
            // Inicial
            [
                'code' => 'ALU-2026-0001',
                'first_name' => 'MATEO ALEJANDRO',
                'last_name' => 'FLORES QUISPE',
                'document_type' => 'DNI',
                'document_number' => '78410293',
                'birth_date' => '2021-04-12',
                'gender' => 'MALE',
                'address' => 'AV. LOS HEROES 450, LIMA',
                'phone' => '987123450',
                'email' => 'mflores@educa.pe',
                'guardian_name' => 'CARLOS FLORES ROJAS',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987123451',
                'guardian_document_number' => '09876541',
                'guardian_email' => 'carlos.flores@gmail.com',
                'level_code' => 'INI',
                'grade' => '5 AÑOS',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0002',
                'first_name' => 'VALENTINA SOFIA',
                'last_name' => 'MENDOZA CONDORI',
                'document_type' => 'DNI',
                'document_number' => '78410294',
                'birth_date' => '2021-08-25',
                'gender' => 'FEMALE',
                'address' => 'JR. LAS FLORES 123, SAN JUAN',
                'phone' => '987123452',
                'email' => 'vmendoza@educa.pe',
                'guardian_name' => 'MARIA CONDORI RUIZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987123453',
                'guardian_document_number' => '09876542',
                'guardian_email' => 'maria.condori@gmail.com',
                'level_code' => 'INI',
                'grade' => '5 AÑOS',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0003',
                'first_name' => 'LUCAS GABRIEL',
                'last_name' => 'ROJAS HUAMAN',
                'document_type' => 'DNI',
                'document_number' => '78410295',
                'birth_date' => '2022-02-14',
                'gender' => 'MALE',
                'address' => 'CALLE SAN MARTIN 302',
                'phone' => '987123454',
                'email' => 'lrojas@educa.pe',
                'guardian_name' => 'JORGE ROJAS PACHECO',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987123455',
                'guardian_document_number' => '09876543',
                'guardian_email' => 'jorge.rojas@gmail.com',
                'level_code' => 'INI',
                'grade' => '4 AÑOS',
                'section' => 'A',
                'has_qr' => false,
            ],

            // Primaria
            [
                'code' => 'ALU-2026-0004',
                'first_name' => 'DIEGO SEBASTIAN',
                'last_name' => 'CASTILLO ALVAREZ',
                'document_type' => 'DNI',
                'document_number' => '74125896',
                'birth_date' => '2018-05-18',
                'gender' => 'MALE',
                'address' => 'AV. PERU 1204, LIMA',
                'phone' => '998877112',
                'email' => 'dcastillo@educa.pe',
                'guardian_name' => 'ROSA ALVAREZ MENDEZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '998877113',
                'guardian_document_number' => '10293841',
                'guardian_email' => 'rosa.alvarez@gmail.com',
                'level_code' => 'PRI',
                'grade' => '1.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0005',
                'first_name' => 'CAMILA BELEN',
                'last_name' => 'GUTIERREZ PAREDES',
                'document_type' => 'DNI',
                'document_number' => '74125897',
                'birth_date' => '2018-09-30',
                'gender' => 'FEMALE',
                'address' => 'JR. BOLOGNESI 540',
                'phone' => '998877114',
                'email' => 'cgutierrez@educa.pe',
                'guardian_name' => 'MIGUEL GUTIERREZ SOTO',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '998877115',
                'guardian_document_number' => '10293842',
                'guardian_email' => 'miguel.gutierrez@gmail.com',
                'level_code' => 'PRI',
                'grade' => '1.º GRADO',
                'section' => 'A',
                'has_qr' => false,
            ],
            [
                'code' => 'ALU-2026-0006',
                'first_name' => 'JOAQUIN ANDRES',
                'last_name' => 'SALAZAR CHAVEZ',
                'document_type' => 'DNI',
                'document_number' => '73214569',
                'birth_date' => '2016-03-22',
                'gender' => 'MALE',
                'address' => 'AV. BRASIL 2300, JESUS MARIA',
                'phone' => '965412387',
                'email' => 'jsalazar@educa.pe',
                'guardian_name' => 'PATRICIA CHAVEZ LUNA',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '965412388',
                'guardian_document_number' => '21436587',
                'guardian_email' => 'patricia.chavez@gmail.com',
                'level_code' => 'PRI',
                'grade' => '3.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0007',
                'first_name' => 'MIA ANTONELLA',
                'last_name' => 'RAMIREZ TORRES',
                'document_type' => 'DNI',
                'document_number' => '72159843',
                'birth_date' => '2014-11-05',
                'gender' => 'FEMALE',
                'address' => 'JR. UNION 890, PUEBLO LIBRE',
                'phone' => '974125863',
                'email' => 'mramirez@educa.pe',
                'guardian_name' => 'EDUARDO RAMIREZ RIOS',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '974125864',
                'guardian_document_number' => '32547698',
                'guardian_email' => 'eduardo.ramirez@gmail.com',
                'level_code' => 'PRI',
                'grade' => '5.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0008',
                'first_name' => 'NICOLAS EMILIANO',
                'last_name' => 'VARGAS CACERES',
                'document_type' => 'DNI',
                'document_number' => '72159844',
                'birth_date' => '2014-07-19',
                'gender' => 'MALE',
                'address' => 'AV. TACNA 412, LIMA',
                'phone' => '974125865',
                'email' => 'nvargas@educa.pe',
                'guardian_name' => 'LILIANA CACERES VELA',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '974125866',
                'guardian_document_number' => '32547699',
                'guardian_email' => 'liliana.caceres@gmail.com',
                'level_code' => 'PRI',
                'grade' => '5.º GRADO',
                'section' => 'B',
                'has_qr' => false,
            ],
            [
                'code' => 'ALU-2026-0009',
                'first_name' => 'EMMA ISABELLA',
                'last_name' => 'CRUZADO ESPINOZA',
                'document_type' => 'DNI',
                'document_number' => '71025841',
                'birth_date' => '2013-01-14',
                'gender' => 'FEMALE',
                'address' => 'CALLE GRAU 145, LINCE',
                'phone' => '951236874',
                'email' => 'ecruzado@educa.pe',
                'guardian_name' => 'HECTOR CRUZADO DIAZ',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '951236875',
                'guardian_document_number' => '43658709',
                'guardian_email' => 'hector.cruzado@gmail.com',
                'level_code' => 'PRI',
                'grade' => '6.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],

            // Secundaria
            [
                'code' => 'ALU-2026-0010',
                'first_name' => 'RODRIGO ALEXANDER',
                'last_name' => 'NAVARRO VILLEGAS',
                'document_type' => 'DNI',
                'document_number' => '60124895',
                'birth_date' => '2011-06-28',
                'gender' => 'MALE',
                'address' => 'AV. SALAVERRY 1850',
                'phone' => '932145870',
                'email' => 'rnavarro@educa.pe',
                'guardian_name' => 'TERESA VILLEGAS PRADO',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '932145871',
                'guardian_document_number' => '54769812',
                'guardian_email' => 'teresa.villegas@gmail.com',
                'level_code' => 'SEC',
                'grade' => '2.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0011',
                'first_name' => 'VALERIA ALESSANDRA',
                'last_name' => 'PENA HINOJOSA',
                'document_type' => 'DNI',
                'document_number' => '60124896',
                'birth_date' => '2010-09-15',
                'gender' => 'FEMALE',
                'address' => 'AV. LARCO 650, MIRAFLORES',
                'phone' => '932145872',
                'email' => 'vpena@educa.pe',
                'guardian_name' => 'FERNANDO PENA CASTRO',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '932145873',
                'guardian_document_number' => '54769813',
                'guardian_email' => 'fernando.pena@gmail.com',
                'level_code' => 'SEC',
                'grade' => '3.º GRADO',
                'section' => 'A',
                'has_qr' => false,
            ],
            [
                'code' => 'ALU-2026-0012',
                'first_name' => 'FABRIZIO DANIEL',
                'last_name' => 'ZEGARRA MONTES',
                'document_type' => 'DNI',
                'document_number' => '58963214',
                'birth_date' => '2009-12-03',
                'gender' => 'MALE',
                'address' => 'JR. HUANCAVELICA 410',
                'phone' => '914785236',
                'email' => 'fzegarra@educa.pe',
                'guardian_name' => 'GLADYS MONTES BARRETO',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '914785237',
                'guardian_document_number' => '65870923',
                'guardian_email' => 'gladys.montes@gmail.com',
                'level_code' => 'SEC',
                'grade' => '5.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
        ];

        $generateQrAction = app(GenerateStudentQr::class);

        foreach ($studentsData as $data) {
            $hasQr = $data['has_qr'];
            $grade = $data['grade'];
            $section = $data['section'];
            $levelCode = $data['level_code'];

            unset($data['has_qr'], $data['grade'], $data['section'], $data['level_code']);
            $data['status'] = StudentStatus::Active;

            $student = Student::updateOrCreate(
                ['document_number' => $data['document_number']],
                $data
            );

            // Find matching classroom
            $classroom = $classrooms->first(function ($c) use ($levelCode, $grade, $section) {
                return $c->educationalLevel?->code === $levelCode
                    && mb_strtoupper($c->grade, 'UTF-8') === $grade
                    && mb_strtoupper($c->section, 'UTF-8') === $section;
            }) ?? $classrooms->first();

            if ($classroom) {
                StudentEnrollment::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'classroom_id' => $classroom->id,
                        'school_year_id' => $year->id,
                    ],
                    [
                        'status' => EnrollmentStatus::Active,
                        'enrolled_at' => '2026-03-01',
                    ]
                );
            }

            // Generate active QR if specified
            if ($hasQr && ! $student->hasActiveQr()) {
                $generateQrAction->execute($student, $admin);
            }
        }
    }
}
