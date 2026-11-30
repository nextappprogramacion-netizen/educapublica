<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        $classrooms = Classroom::with(['educationalLevel', 'shift'])->where('is_active', true)->get();
        if ($classrooms->isEmpty()) {
            $this->call(AcademicStructureSeeder::class);
            $classrooms = Classroom::with(['educationalLevel', 'shift'])->where('is_active', true)->get();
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

            // Additional realistic Peruvian students across Inicial, Primaria & Secundaria
            [
                'code' => 'ALU-2026-0013',
                'first_name' => 'THIAGO MATIAS',
                'last_name' => 'QUISPE MAMANI',
                'document_type' => 'DNI',
                'document_number' => '78410296',
                'birth_date' => '2022-05-19',
                'gender' => 'MALE',
                'address' => 'AV. UNIVERSITARIA 1420, LOS OLIVOS',
                'phone' => '987650101',
                'email' => 'tquispe@educa.pe',
                'guardian_name' => 'JUAN QUISPE APAZA',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650102',
                'guardian_document_number' => '41236501',
                'guardian_email' => 'juan.quispe@gmail.com',
                'level_code' => 'INI',
                'grade' => '3 AÑOS',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0014',
                'first_name' => 'SOFIA RENATA',
                'last_name' => 'CHAVEZ HUERTAS',
                'document_type' => 'DNI',
                'document_number' => '78410297',
                'birth_date' => '2021-10-08',
                'gender' => 'FEMALE',
                'address' => 'CALLE LAS ORQUIDEAS 215, SURCO',
                'phone' => '987650103',
                'email' => 'schavez@educa.pe',
                'guardian_name' => 'ELENA HUERTAS DIAZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650104',
                'guardian_document_number' => '41236502',
                'guardian_email' => 'elena.huertas@gmail.com',
                'level_code' => 'INI',
                'grade' => '4 AÑOS',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0015',
                'first_name' => 'SANTIAGO BENJAMIN',
                'last_name' => 'TORRES VILLANUEVA',
                'document_type' => 'DNI',
                'document_number' => '78410298',
                'birth_date' => '2020-07-03',
                'gender' => 'MALE',
                'address' => 'JR. ICA 680, BREÑA',
                'phone' => '987650105',
                'email' => 'storres@educa.pe',
                'guardian_name' => 'LUIS TORRES SALAS',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650106',
                'guardian_document_number' => '41236503',
                'guardian_email' => 'luis.torres@gmail.com',
                'level_code' => 'INI',
                'grade' => '5 AÑOS',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0016',
                'first_name' => 'LUCIANA GABRIELA',
                'last_name' => 'SANCHEZ MORALES',
                'document_type' => 'DNI',
                'document_number' => '74125898',
                'birth_date' => '2018-03-11',
                'gender' => 'FEMALE',
                'address' => 'AV. AREQUIPA 3210, SAN ISIDRO',
                'phone' => '987650107',
                'email' => 'lsanchez@educa.pe',
                'guardian_name' => 'ANA MORALES CAMPOS',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650108',
                'guardian_document_number' => '41236504',
                'guardian_email' => 'ana.morales@gmail.com',
                'level_code' => 'PRI',
                'grade' => '1.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0017',
                'first_name' => 'SEBASTIAN ALONSO',
                'last_name' => 'DIAZ PALOMINO',
                'document_type' => 'DNI',
                'document_number' => '74125899',
                'birth_date' => '2017-06-27',
                'gender' => 'MALE',
                'address' => 'AV. BENAVIDES 1890, MIRAFLORES',
                'phone' => '987650109',
                'email' => 'sdiaz@educa.pe',
                'guardian_name' => 'PEDRO DIAZ LOPEZ',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650110',
                'guardian_document_number' => '41236505',
                'guardian_email' => 'pedro.diaz@gmail.com',
                'level_code' => 'PRI',
                'grade' => '2.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0018',
                'first_name' => 'ARIANA MILAGROS',
                'last_name' => 'ESPINOZA RAMOS',
                'document_type' => 'DNI',
                'document_number' => '74125900',
                'birth_date' => '2017-11-16',
                'gender' => 'FEMALE',
                'address' => 'JR. CALLAO 405, MAGDALENA',
                'phone' => '987650111',
                'email' => 'aespinoza@educa.pe',
                'guardian_name' => 'CARMEN RAMOS VERA',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650112',
                'guardian_document_number' => '41236506',
                'guardian_email' => 'carmen.ramos@gmail.com',
                'level_code' => 'PRI',
                'grade' => '2.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0019',
                'first_name' => 'GAEL ENRIQUE',
                'last_name' => 'PAREDES CORDOVA',
                'document_type' => 'DNI',
                'document_number' => '73214570',
                'birth_date' => '2016-01-29',
                'gender' => 'MALE',
                'address' => 'AV. ANGAMOS ESTE 920, SURQUILLO',
                'phone' => '987650113',
                'email' => 'gparedes@educa.pe',
                'guardian_name' => 'OSCAR PAREDES CRUZ',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650114',
                'guardian_document_number' => '41236507',
                'guardian_email' => 'oscar.paredes@gmail.com',
                'level_code' => 'PRI',
                'grade' => '3.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0020',
                'first_name' => 'DANNA VICTORIA',
                'last_name' => 'MORALES AGUILAR',
                'document_type' => 'DNI',
                'document_number' => '73214571',
                'birth_date' => '2015-08-04',
                'gender' => 'FEMALE',
                'address' => 'AV. AVIACION 2450, SAN BORJA',
                'phone' => '987650115',
                'email' => 'dmorales@educa.pe',
                'guardian_name' => 'SILVIA AGUILAR PEREZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650116',
                'guardian_document_number' => '41236508',
                'guardian_email' => 'silvia.aguilar@gmail.com',
                'level_code' => 'PRI',
                'grade' => '4.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0021',
                'first_name' => 'BRUNO ALEJANDRO',
                'last_name' => 'HUAMAN GARCIA',
                'document_type' => 'DNI',
                'document_number' => '73214572',
                'birth_date' => '2015-04-21',
                'gender' => 'MALE',
                'address' => 'CALLE LOS PINOS 118, SAN MIGUEL',
                'phone' => '987650117',
                'email' => 'bhuaman@educa.pe',
                'guardian_name' => 'RICARDO HUAMAN SOTO',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650118',
                'guardian_document_number' => '41236509',
                'guardian_email' => 'ricardo.huaman@gmail.com',
                'level_code' => 'PRI',
                'grade' => '4.º GRADO',
                'section' => 'B',
                'has_qr' => false,
                'status' => StudentStatus::Inactive,
                'status_reason' => 'LICENCIA TEMPORAL POR VIAJE FAMILIAR',
            ],
            [
                'code' => 'ALU-2026-0022',
                'first_name' => 'ISABELLA CAMILA',
                'last_name' => 'PEREZ DELGADO',
                'document_type' => 'DNI',
                'document_number' => '71025842',
                'birth_date' => '2013-09-12',
                'gender' => 'FEMALE',
                'address' => 'AV. LA MARINA 1600, PUEBLO LIBRE',
                'phone' => '987650119',
                'email' => 'iperez@educa.pe',
                'guardian_name' => 'LAURA DELGADO NUNEZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650120',
                'guardian_document_number' => '41236510',
                'guardian_email' => 'laura.delgado@gmail.com',
                'level_code' => 'PRI',
                'grade' => '6.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0023',
                'first_name' => 'ADRIAN ESTEBAN',
                'last_name' => 'LOPEZ FERNANDEZ',
                'document_type' => 'DNI',
                'document_number' => '60124897',
                'birth_date' => '2012-02-09',
                'gender' => 'MALE',
                'address' => 'AV. JAVIER PRADO ESTE 4200, SURCO',
                'phone' => '987650121',
                'email' => 'alopez@educa.pe',
                'guardian_name' => 'CESAR LOPEZ MEDINA',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650122',
                'guardian_document_number' => '41236511',
                'guardian_email' => 'cesar.lopez@gmail.com',
                'level_code' => 'SEC',
                'grade' => '1.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0024',
                'first_name' => 'FERNANDA LUCIA',
                'last_name' => 'GOMEZ SALINAS',
                'document_type' => 'DNI',
                'document_number' => '60124898',
                'birth_date' => '2012-07-18',
                'gender' => 'FEMALE',
                'address' => 'JR. CAMANA 710, LIMA',
                'phone' => '987650123',
                'email' => 'fgomez@educa.pe',
                'guardian_name' => 'ROXANA SALINAS ORTIZ',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650124',
                'guardian_document_number' => '41236512',
                'guardian_email' => 'roxana.salinas@gmail.com',
                'level_code' => 'SEC',
                'grade' => '1.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0025',
                'first_name' => 'LEONARDO JOSUE',
                'last_name' => 'SILVA MENDEZ',
                'document_type' => 'DNI',
                'document_number' => '60124899',
                'birth_date' => '2011-03-25',
                'gender' => 'MALE',
                'address' => 'AV. PETIT THOUARS 2190, LINCE',
                'phone' => '987650125',
                'email' => 'lsilva@educa.pe',
                'guardian_name' => 'VICTOR SILVA RUIZ',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650126',
                'guardian_document_number' => '41236513',
                'guardian_email' => 'victor.silva@gmail.com',
                'level_code' => 'SEC',
                'grade' => '2.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0026',
                'first_name' => 'JIMENA PAOLA',
                'last_name' => 'CASTRO VALDEZ',
                'document_type' => 'DNI',
                'document_number' => '60124900',
                'birth_date' => '2010-05-14',
                'gender' => 'FEMALE',
                'address' => 'AV. SAN LUIS 1980, SAN BORJA',
                'phone' => '987650127',
                'email' => 'jcastro@educa.pe',
                'guardian_name' => 'MONICA VALDEZ REYES',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650128',
                'guardian_document_number' => '41236514',
                'guardian_email' => 'monica.valdez@gmail.com',
                'level_code' => 'SEC',
                'grade' => '3.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0027',
                'first_name' => 'RENZO GABRIEL',
                'last_name' => 'REYES CARBAJAL',
                'document_type' => 'DNI',
                'document_number' => '58963215',
                'birth_date' => '2010-10-30',
                'gender' => 'MALE',
                'address' => 'CALLE BOLIVAR 340, BARRANCO',
                'phone' => '987650129',
                'email' => 'rreyes@educa.pe',
                'guardian_name' => 'ARTURO REYES PAZ',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650130',
                'guardian_document_number' => '41236515',
                'guardian_email' => 'arturo.reyes@gmail.com',
                'level_code' => 'SEC',
                'grade' => '4.º GRADO',
                'section' => 'A',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0028',
                'first_name' => 'ALESSIA MARIANA',
                'last_name' => 'ROMERO VELASQUEZ',
                'document_type' => 'DNI',
                'document_number' => '58963216',
                'birth_date' => '2010-01-17',
                'gender' => 'FEMALE',
                'address' => 'AV. PRIMAVERA 1540, SURCO',
                'phone' => '987650131',
                'email' => 'aromero@educa.pe',
                'guardian_name' => 'CLAUDIA VELASQUEZ LIMA',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650132',
                'guardian_document_number' => '41236516',
                'guardian_email' => 'claudia.velasquez@gmail.com',
                'level_code' => 'SEC',
                'grade' => '4.º GRADO',
                'section' => 'B',
                'has_qr' => false,
                'status' => StudentStatus::Inactive,
                'status_reason' => 'SUSPENSIÓN TEMPORAL DE ASISTENCIA POR TRÁMITE DOCUMENTARIO',
            ],
            [
                'code' => 'ALU-2026-0029',
                'first_name' => 'MATIAS EDUARDO',
                'last_name' => 'FLORES CARDENAS',
                'document_type' => 'DNI',
                'document_number' => '58963217',
                'birth_date' => '2009-04-23',
                'gender' => 'MALE',
                'address' => 'AV. CAMINOS DEL INCA 2890, SURCO',
                'phone' => '987650133',
                'email' => 'mfloresc@educa.pe',
                'guardian_name' => 'MARCO FLORES LEON',
                'guardian_relationship' => 'PADRE',
                'guardian_phone' => '987650134',
                'guardian_document_number' => '41236517',
                'guardian_email' => 'marco.flores@gmail.com',
                'level_code' => 'SEC',
                'grade' => '5.º GRADO',
                'section' => 'B',
                'has_qr' => true,
            ],
            [
                'code' => 'ALU-2026-0030',
                'first_name' => 'ANTONELLA NICOLE',
                'last_name' => 'MEDINA SOLIS',
                'document_type' => 'DNI',
                'document_number' => '58963218',
                'birth_date' => '2009-08-11',
                'gender' => 'FEMALE',
                'address' => 'AV. EL POLO 610, SURCO',
                'phone' => '987650135',
                'email' => 'amedina@educa.pe',
                'guardian_name' => 'GABRIELA SOLIS VARGAS',
                'guardian_relationship' => 'MADRE',
                'guardian_phone' => '987650136',
                'guardian_document_number' => '41236518',
                'guardian_email' => 'gabriela.solis@gmail.com',
                'level_code' => 'SEC',
                'grade' => '5.º GRADO',
                'section' => 'A',
                'has_qr' => false,
                'status' => StudentStatus::Withdrawn,
                'status_reason' => 'TRASLADO A OTRA INSTITUCIÓN EDUCATIVA',
            ],
        ];

        $year2025 = SchoolYear::where('name', '2025')->first();
        $generateQrAction = app(GenerateStudentQr::class);

        foreach ($studentsData as $index => $data) {
            $hasQr = $data['has_qr'];
            $grade = $data['grade'];
            $section = $data['section'];
            $levelCode = $data['level_code'];
            $targetStatus = $data['status'] ?? StudentStatus::Active;
            $statusReason = $data['status_reason'] ?? null;

            unset($data['has_qr'], $data['grade'], $data['section'], $data['level_code'], $data['status_reason']);
            $data['status'] = $targetStatus;

            $student = Student::updateOrCreate(
                ['document_number' => $data['document_number']],
                $data
            );

            // Match classroom resiliently by level + grade prefix/name + section
            $gradePrefix = preg_replace('/[^0-9]/', '', $grade);
            $classroom = $classrooms->first(function ($c) use ($levelCode, $grade, $section) {
                return $c->educationalLevel?->code === $levelCode
                    && mb_strtoupper($c->grade, 'UTF-8') === $grade
                    && mb_strtoupper($c->section, 'UTF-8') === $section;
            }) ?? $classrooms->first(function ($c) use ($levelCode, $gradePrefix, $section) {
                return $c->educationalLevel?->code === $levelCode
                    && $gradePrefix !== ''
                    && str_starts_with(preg_replace('/[^0-9]/', '', $c->grade), $gradePrefix)
                    && mb_strtoupper($c->section, 'UTF-8') === $section;
            }) ?? $classrooms->first(fn ($c) => $c->educationalLevel?->code === $levelCode)
                ?? $classrooms->first();

            if ($classroom) {
                StudentEnrollment::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'classroom_id' => $classroom->id,
                        'school_year_id' => $year->id,
                    ],
                    [
                        'status' => $targetStatus === StudentStatus::Withdrawn
                            ? EnrollmentStatus::Withdrawn
                            : EnrollmentStatus::Active,
                        'enrolled_at' => '2026-03-01',
                        'withdrawn_at' => $targetStatus === StudentStatus::Withdrawn ? '2026-06-15' : null,
                    ]
                );

                // Add historical 2025 enrollment for the first 10 students so Academic History tab is populated
                if ($year2025 && $index < 10) {
                    StudentEnrollment::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'classroom_id' => $classroom->id,
                            'school_year_id' => $year2025->id,
                        ],
                        [
                            'status' => EnrollmentStatus::Transferred,
                            'enrolled_at' => '2025-03-03',
                            'withdrawn_at' => '2025-12-19',
                        ]
                    );
                }
            }

            // Record auditable status log for non-active students
            if ($statusReason && ! $student->statusLogs()->exists()) {
                StudentStatusLog::create([
                    'student_id' => $student->id,
                    'previous_status' => StudentStatus::Active->value,
                    'new_status' => $targetStatus->value,
                    'reason' => $statusReason,
                    'changed_by' => $admin->id,
                ]);
            }

            // Generate active QR if specified
            if ($hasQr && ! $student->hasActiveQr()) {
                $generateQrAction->execute($student, $admin);
            }
        }

        // Fill 1.º GRADO "A" Turno Mañana (Primaria) up to 100% of its configured capacity (aforo completo)
        $this->fillFirstGradeMorningAToCapacity($classrooms, $year, $year2025, $admin, $generateQrAction);

        // Fill ALL remaining active classrooms across Inicial, Primaria, and Secundaria up to 100% of their capacity
        $this->fillAllRemainingClassroomsToCapacity($classrooms, $year, $admin);
    }

    /**
     * Populate 1.º GRADO "A" Turno Mañana (Primaria) until its active enrollment count reaches full capacity.
     *
     * @param  Collection<int, Classroom>  $classrooms
     */
    protected function fillFirstGradeMorningAToCapacity(
        $classrooms,
        SchoolYear $year,
        ?SchoolYear $year2025,
        User $admin,
        GenerateStudentQr $generateQrAction
    ): void {
        $targetClassroom = $classrooms->first(function (Classroom $c): bool {
            $isPrimaria = $c->educationalLevel?->code === 'PRI'
                || str_contains(mb_strtoupper((string) $c->educationalLevel?->name, 'UTF-8'), 'PRIMARIA');
            $isFirstGrade = str_starts_with(preg_replace('/[^0-9]/', '', (string) $c->grade), '1');
            $isSectionA = mb_strtoupper((string) $c->section, 'UTF-8') === 'A';
            $shiftName = mb_strtoupper((string) $c->shift?->name, 'UTF-8');
            $isMorning = $shiftName === '' || str_contains($shiftName, 'MAÑANA') || str_contains($shiftName, 'MANANA');

            return $isPrimaria && $isFirstGrade && $isSectionA && $isMorning;
        });

        if (! $targetClassroom) {
            return;
        }

        $capacity = max(1, (int) ($targetClassroom->capacity ?: 30));

        $rosterFirstGradeA = [
            ['ALU-2026-0031', 'LIAM MATEO', 'AGUILAR HUAMAN', '74890101', '2019-03-14', 'MALE', 'AV. BRASIL 1420, PUEBLO LIBRE', 'RAUL AGUILAR SOTO', 'PADRE', '42150101'],
            ['ALU-2026-0032', 'ZOE VALENTINA', 'ALVARADO QUISPE', '74890102', '2019-06-22', 'FEMALE', 'JR. HUASCAR 532, JESUS MARIA', 'MIRIAM QUISPE LUNA', 'MADRE', '42150102'],
            ['ALU-2026-0033', 'IAN SANTIAGO', 'BENITES ROJAS', '74890103', '2019-09-05', 'MALE', 'CALLE LOS LAURELES 218, LINCE', 'JAVIER BENITES PAZ', 'PADRE', '42150103'],
            ['ALU-2026-0034', 'EMILIA VICTORIA', 'CACERES MENDOZA', '74890104', '2019-01-19', 'FEMALE', 'AV. BOLIVAR 980, PUEBLO LIBRE', 'ROCIO MENDOZA VERA', 'MADRE', '42150104'],
            ['ALU-2026-0035', 'GAEL SEBASTIAN', 'CAMPOS DELGADO', '74890105', '2019-11-11', 'MALE', 'JR. LIMA 410, MAGDALENA', 'DANIEL CAMPOS RIOS', 'PADRE', '42150105'],
            ['ALU-2026-0036', 'MARTINA LUCIA', 'CARPIO SALAZAR', '74890106', '2019-04-28', 'FEMALE', 'AV. SUCRE 745, PUEBLO LIBRE', 'VERONICA SALAZAR CRUZ', 'MADRE', '42150106'],
            ['ALU-2026-0037', 'NOAH ALEJANDRO', 'CARRASCO TORRES', '74890107', '2019-07-30', 'MALE', 'CALLE SAN JOSE 154, BREÑA', 'MARIO CARRASCO LEON', 'PADRE', '42150107'],
            ['ALU-2026-0038', 'CATALINA BELEN', 'CHAVEZ ESPINOZA', '74890108', '2019-02-09', 'FEMALE', 'AV. ARICA 1130, BREÑA', 'SANDRA ESPINOZA DIAZ', 'MADRE', '42150108'],
            ['ALU-2026-0039', 'DYLAN JOAQUIN', 'CORDOVA PAREDES', '74890109', '2019-08-17', 'MALE', 'JR. ORBEGOSO 620, BREÑA', 'HUGO CORDOVA VELA', 'PADRE', '42150109'],
            ['ALU-2026-0040', 'RENATA ISABELLA', 'CORNEJO VARGAS', '74890110', '2019-05-03', 'FEMALE', 'AV. CUBA 830, JESUS MARIA', 'KARINA VARGAS SOTO', 'MADRE', '42150110'],
            ['ALU-2026-0041', 'BENJAMIN ANDRE', 'DELGADO RAMOS', '74890111', '2019-10-25', 'MALE', 'CALLE ALMAGRO 309, JESUS MARIA', 'SERGIO DELGADO ORTIZ', 'PADRE', '42150111'],
            ['ALU-2026-0042', 'ABIGAIL SOFIA', 'ESCOBAR MORALES', '74890112', '2019-12-12', 'FEMALE', 'AV. GARZON 1540, JESUS MARIA', 'PAOLA MORALES REYES', 'MADRE', '42150112'],
            ['ALU-2026-0043', 'MAXIMO NICOLAS', 'FERNANDEZ CASTRO', '74890113', '2019-03-07', 'MALE', 'JR. PUMACAHUA 912, JESUS MARIA', 'ALBERTO FERNANDEZ GIL', 'PADRE', '42150113'],
            ['ALU-2026-0044', 'JULIETA CAMILA', 'FIGUEROA SILVA', '74890114', '2019-06-15', 'FEMALE', 'AV. SALAVERRY 940, JESUS MARIA', 'NATALIA SILVA PRADO', 'MADRE', '42150114'],
            ['ALU-2026-0045', 'EMILIANO GABRIEL', 'FUENTES HERRERA', '74890115', '2019-09-29', 'MALE', 'CALLE CAPAC YUPANQUI 415, LINCE', 'GUSTAVO FUENTES CANO', 'PADRE', '42150115'],
            ['ALU-2026-0046', 'VALERIA ANTONELLA', 'GALVEZ MEDINA', '74890116', '2019-01-31', 'FEMALE', 'AV. ARENALES 1780, LINCE', 'JESSICA MEDINA SOLIS', 'MADRE', '42150116'],
            ['ALU-2026-0047', 'TOMAS ALONSO', 'GAMARRA PALOMINO', '74890117', '2019-07-08', 'MALE', 'JR. SOLEDAD 260, LINCE', 'RUBEN GAMARRA PENA', 'PADRE', '42150117'],
            ['ALU-2026-0048', 'BIANCA MILAGROS', 'GUERRERO LOPEZ', '74890118', '2019-04-16', 'FEMALE', 'AV. CANEVARO 620, LINCE', 'CECILIA LOPEZ NUNEZ', 'MADRE', '42150118'],
            ['ALU-2026-0049', 'SAMUEL EDUARDO', 'HERRERA SALINAS', '74890119', '2019-11-21', 'MALE', 'CALLE LOS CEDROS 185, SAN ISIDRO', 'DAVID HERRERA MONTES', 'PADRE', '42150119'],
            ['ALU-2026-0050', 'ALONDRA FERNANDA', 'HUERTA ZEGARRA', '74890120', '2019-02-24', 'FEMALE', 'AV. PERSHING 590, MAGDALENA', 'MARISOL ZEGARRA RUIZ', 'MADRE', '42150120'],
            ['ALU-2026-0051', 'CRISTOBAL DANIEL', 'JIMENEZ VILLANUEVA', '74890121', '2019-08-04', 'MALE', 'JR. TACNA 740, MAGDALENA', 'ERNESTO JIMENEZ LIMA', 'PADRE', '42150121'],
            ['ALU-2026-0052', 'RAFAELA PAOLA', 'LINARES CORDOVA', '74890122', '2019-05-19', 'FEMALE', 'AV. LA MARINA 890, PUEBLO LIBRE', 'BEATRIZ CORDOVA PAZ', 'MADRE', '42150122'],
            ['ALU-2026-0053', 'AARON ESTEBAN', 'LOZANO CARBAJAL', '74890123', '2019-10-02', 'MALE', 'CALLE CLEMENTE X 212, PUEBLO LIBRE', 'WALTER LOZANO APAZA', 'PADRE', '42150123'],
            ['ALU-2026-0054', 'MICAELA RENATA', 'MALDONADO REYES', '74890124', '2019-12-27', 'FEMALE', 'JR. SAN MARTIN 635, PUEBLO LIBRE', 'FIORELLA REYES VERA', 'MADRE', '42150124'],
            ['ALU-2026-0055', 'FACUNDO MATIAS', 'MIRANDA ROMERO', '74890125', '2019-03-23', 'MALE', 'AV. UNIVERSITARIA 610, SAN MIGUEL', 'IVAN MIRANDA CASTRO', 'PADRE', '42150125'],
            ['ALU-2026-0056', 'DOMINIQUE ALESSIA', 'MONTOYA CARDENAS', '74890126', '2019-06-09', 'FEMALE', 'CALLE LIBERTAD 480, SAN MIGUEL', 'VANESSA CARDENAS GIL', 'MADRE', '42150126'],
            ['ALU-2026-0057', 'SANTINO JOSUE', 'NUNEZ VELASQUEZ', '74890127', '2019-09-14', 'MALE', 'AV. PRECURSORES 315, SAN MIGUEL', 'PERCY NUNEZ TORRES', 'PADRE', '42150127'],
            ['ALU-2026-0058', 'LUANA GABRIELA', 'OLIVARES PACHECO', '74890128', '2019-01-07', 'FEMALE', 'JR. BOLOGNESI 812, SAN MIGUEL', 'DIANA PACHECO FLORES', 'MADRE', '42150128'],
            ['ALU-2026-0059', 'BASTIAN ALEXANDER', 'ORTEGA HINOJOSA', '74890129', '2019-04-02', 'MALE', 'AV. BRASIL 2810, MAGDALENA', 'OMAR ORTEGA SALAS', 'PADRE', '42150129'],
            ['ALU-2026-0060', 'MAIA ANTONELLA', 'PALACIOS BARRETO', '74890130', '2019-07-19', 'FEMALE', 'CALLE JUNIN 340, MAGDALENA', 'LORENA BARRETO DIAZ', 'MADRE', '42150130'],
        ];

        // Ensure existing active students in this classroom also have QR codes for complete classroom attendance
        $existingClassroomStudents = Student::whereHas('enrollments', function ($q) use ($targetClassroom, $year) {
            $q->where('classroom_id', $targetClassroom->id)
                ->where('school_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active->value);
        })->get();

        foreach ($existingClassroomStudents as $existingStudent) {
            if (! $existingStudent->hasActiveQr()) {
                $generateQrAction->execute($existingStudent, $admin);
            }
        }

        foreach ($rosterFirstGradeA as $idx => [$code, $firstName, $lastName, $dni, $birthDate, $gender, $address, $guardianName, $guardianRel, $guardianDni]) {
            $currentActiveCount = StudentEnrollment::where('classroom_id', $targetClassroom->id)
                ->where('school_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active)
                ->count();

            $alreadyEnrolled = Student::where('document_number', $dni)
                ->whereHas('enrollments', fn ($q) => $q->where('classroom_id', $targetClassroom->id)->where('school_year_id', $year->id)->where('status', EnrollmentStatus::Active->value))
                ->exists();

            if (! $alreadyEnrolled && $currentActiveCount >= $capacity) {
                break;
            }

            $seq = str_pad((string) ($idx + 31), 2, '0', STR_PAD_LEFT);
            $emailSlug = strtolower(explode(' ', $firstName)[0][0].explode(' ', $lastName)[0]).$seq;
            $guardianSlug = strtolower(str_replace(' ', '.', $guardianName));

            $student = Student::updateOrCreate(
                ['document_number' => $dni],
                [
                    'code' => $code,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'document_type' => 'DNI',
                    'birth_date' => $birthDate,
                    'gender' => $gender,
                    'address' => $address,
                    'phone' => '994210'.str_pad((string) ($idx + 10), 3, '0', STR_PAD_LEFT),
                    'email' => "{$emailSlug}@educa.pe",
                    'guardian_name' => $guardianName,
                    'guardian_relationship' => $guardianRel,
                    'guardian_phone' => '995320'.str_pad((string) ($idx + 10), 3, '0', STR_PAD_LEFT),
                    'guardian_document_number' => $guardianDni,
                    'guardian_email' => "{$guardianSlug}@gmail.com",
                    'status' => StudentStatus::Active,
                ]
            );

            StudentEnrollment::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'classroom_id' => $targetClassroom->id,
                    'school_year_id' => $year->id,
                ],
                [
                    'status' => EnrollmentStatus::Active,
                    'enrolled_at' => '2026-03-01',
                    'withdrawn_at' => null,
                ]
            );

            if (! $student->hasActiveQr()) {
                $generateQrAction->execute($student, $admin);
            }
        }
    }

    /**
     * Bulk-populate every active classroom in the institution until active enrollments reach 100% of capacity.
     *
     * @param  Collection<int, Classroom>  $classrooms
     */
    protected function fillAllRemainingClassroomsToCapacity(
        $classrooms,
        SchoolYear $year,
        User $admin
    ): void {
        DB::disableQueryLog();

        $maleFirstNames = [
            'MATEO ALEJANDRO', 'LIAM SEBASTIAN', 'THIAGO MATIAS', 'SANTIAGO BENJAMIN', 'LUCAS GABRIEL',
            'DIEGO ALONSO', 'JOAQUIN ANDRES', 'NICOLAS EMILIANO', 'RODRIGO ALEXANDER', 'FABRIZIO DANIEL',
            'GAEL ENRIQUE', 'ADRIAN ESTEBAN', 'LEONARDO JOSUE', 'RENZO MARTÍN', 'MATIAS EDUARDO',
            'IAN VALENTIN', 'NOAH JOAQUIN', 'DYLAN PATRICIO', 'MAXIMO NICOLAS', 'EMILIANO ANDRE',
            'TOMAS IGNACIO', 'SAMUEL DAVID', 'CRISTOBAL ARTURO', 'AARON GONZALO', 'FACUNDO JAVIER',
            'SANTINO RAFAEL', 'BASTIAN MARCELO', 'ALVARO MAURICIO', 'GONZALO HERNAN', 'BRUNO ESTEFANO',
            'FRANCO LUCIANO', 'SERGIO ALBERTO', 'PIERO ALESSANDRO', 'MARCELO ENRIQUE', 'HUGO FERNANDO',
            'CESAR AUGUSTO', 'ESTEBAN MIGUEL', 'DANIEL RICARDO', 'JORGE ALONSO', 'PABLO EMILIO',
        ];

        $femaleFirstNames = [
            'VALENTINA SOFIA', 'CAMILA BELEN', 'MIA ANTONELLA', 'EMMA ISABELLA', 'VALERIA ALESSANDRA',
            'SOFIA RENATA', 'LUCIANA GABRIELA', 'ARIANA MILAGROS', 'DANNA VICTORIA', 'ISABELLA CAMILA',
            'FERNANDA LUCIA', 'JIMENA PAOLA', 'ALESSIA MARIANA', 'ANTONELLA NICOLE', 'ZOE VALENTINA',
            'EMILIA VICTORIA', 'MARTINA LUCIA', 'CATALINA BELEN', 'RENATA ISABELLA', 'ABIGAIL SOFIA',
            'JULIETA CAMILA', 'BIANCA MILAGROS', 'ALONDRA FERNANDA', 'RAFAELA PAOLA', 'MICAELA RENATA',
            'DOMINIQUE ALESSIA', 'LUANA GABRIELA', 'MAIA ANTONELLA', 'XIMENA CAROLINA', 'PAULA ANDREA',
            'ANDREA CELESTE', 'CLAUDIA FIORELLA', 'NATALIA ROMINA', 'KIARA DANIELA', 'BRIANA VALERIA',
            'ABRIL MACARENA', 'REGINA SOLANGE', 'ELENA VICTORIA', 'FATIMA ROCIO', 'MARIANA CECILIA',
        ];

        $guardianMaleNames = [
            'CARLOS', 'JORGE', 'MIGUEL', 'EDUARDO', 'HECTOR', 'FERNANDO', 'JUAN', 'LUIS', 'PEDRO', 'OSCAR',
            'RICARDO', 'CESAR', 'VICTOR', 'ARTURO', 'MARCO', 'RAUL', 'JAVIER', 'DANIEL', 'MARIO', 'HUGO',
            'SERGIO', 'ALBERTO', 'GUSTAVO', 'RUBEN', 'DAVID', 'ERNESTO', 'WALTER', 'IVAN', 'PERCY', 'OMAR',
        ];

        $guardianFemaleNames = [
            'MARIA', 'ROSA', 'PATRICIA', 'LILIANA', 'TERESA', 'GLADYS', 'ELENA', 'ANA', 'CARMEN', 'SILVIA',
            'LAURA', 'ROXANA', 'MONICA', 'CLAUDIA', 'GABRIELA', 'MIRIAM', 'ROCIO', 'VERONICA', 'SANDRA', 'KARINA',
            'PAOLA', 'NATALIA', 'JESSICA', 'CECILIA', 'MARISOL', 'BEATRIZ', 'FIORELLA', 'VANESSA', 'DIANA', 'LORENA',
        ];

        $surnames = [
            'QUISPE', 'FLORES', 'ROJAS', 'HUAMAN', 'SANCHEZ', 'GARCIA', 'RODRIGUEZ', 'TORRES', 'RAMIREZ', 'DIAZ',
            'CHAVEZ', 'CASTILLO', 'MENDOZA', 'VARGAS', 'CRUZ', 'MORALES', 'GUTIERREZ', 'REYES', 'GONZALES', 'PEREZ',
            'PAREDES', 'ESPINOZA', 'RAMOS', 'SALAZAR', 'ROMERO', 'SILVA', 'CASTRO', 'CORDOVA', 'DELGADO', 'AGUILAR',
            'FERNANDEZ', 'LOPEZ', 'GOMEZ', 'MEDINA', 'HERRERA', 'PALOMINO', 'VILLANUEVA', 'CARRASCO', 'CACERES', 'ALVARADO',
            'BENITES', 'CAMPOS', 'CARPIO', 'CORNEJO', 'ESCOBAR', 'FIGUEROA', 'FUENTES', 'GALVEZ', 'GAMARRA', 'GUERRERO',
            'HUERTA', 'JIMENEZ', 'LINARES', 'LOZANO', 'MALDONADO', 'MIRANDA', 'MONTOYA', 'NUNEZ', 'OLIVARES', 'ORTEGA',
        ];

        $streets = [
            'AV. AREQUIPA', 'AV. BRASIL', 'AV. UNIVERSITARIA', 'AV. LA MARINA', 'AV. SALAVERRY',
            'JR. DE LA UNION', 'JR. HUANCAVELICA', 'JR. LIMA', 'CALLE LAS FLORES', 'CALLE LOS PINOS',
            'AV. BENAVIDES', 'AV. JAVIER PRADO', 'AV. ANGAMOS', 'AV. BOLIVAR', 'AV. SUCRE',
            'JR. BOLOGNESI', 'CALLE SAN MARTIN', 'AV. ARENALES', 'AV. PETIT THOUARS', 'AV. AVIACION',
        ];

        $districts = [
            'LIMA', 'JESUS MARIA', 'PUEBLO LIBRE', 'LINCE', 'MAGDALENA',
            'SAN MIGUEL', 'BREÑA', 'SURCO', 'MIRAFLORES', 'SAN BORJA',
            'LOS OLIVOS', 'SAN ISIDRO', 'SURQUILLO', 'LA VICTORIA',
        ];

        // Count active enrollments per classroom in one query
        $activeCounts = StudentEnrollment::query()
            ->where('school_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->selectRaw('classroom_id, COUNT(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        $existingCodes = array_flip(Student::withTrashed()->pluck('code')->all());
        $existingDnis = array_flip(Student::withTrashed()->whereNotNull('document_number')->pluck('document_number')->all());

        $nowUtc = now('UTC')->toDateTimeString();
        $studentsToInsert = [];
        $classroomAssignmentByDni = [];
        $seq = 61;

        foreach ($classrooms->sortBy('id') as $classroom) {
            $capacity = max(1, (int) ($classroom->capacity ?: 30));
            $currentCount = (int) ($activeCounts[$classroom->id] ?? 0);
            $missingSeats = $capacity - $currentCount;

            if ($missingSeats <= 0) {
                continue;
            }

            $birthYear = $this->inferBirthYearForClassroom($classroom);

            for ($seat = 0; $seat < $missingSeats; $seat++) {
                while (
                    isset($existingCodes[sprintf('ALU-2026-%04d', $seq)])
                    || isset($existingDnis[(string) (75100000 + $seq)])
                ) {
                    $seq++;
                }

                $code = sprintf('ALU-2026-%04d', $seq);
                $dni = (string) (75100000 + $seq);
                $existingCodes[$code] = true;
                $existingDnis[$dni] = true;
                $isFemale = ($seq % 2 === 0);

                $firstName = $isFemale
                    ? $femaleFirstNames[($seq * 3 + $classroom->id) % count($femaleFirstNames)]
                    : $maleFirstNames[($seq * 3 + $classroom->id) % count($maleFirstNames)];

                $paternalIdx = ($seq * 7 + $classroom->id) % count($surnames);
                $maternalIdx = ($paternalIdx + 1 + (($seq * 5) % (count($surnames) - 1))) % count($surnames);
                $paternal = $surnames[$paternalIdx];
                $maternal = $surnames[$maternalIdx];
                $lastName = "{$paternal} {$maternal}";

                $month = (($seq * 3) % 12) + 1;
                $day = (($seq * 7) % 28) + 1;
                $birthDate = sprintf('%04d-%02d-%02d', $birthYear, $month, $day);

                $street = $streets[$seq % count($streets)];
                $houseNum = 110 + (($seq * 13) % 2800);
                $district = $districts[($seq + $classroom->id) % count($districts)];

                $isMotherGuardian = ($seq % 3 !== 0);
                $guardianFirst = $isMotherGuardian
                    ? $guardianFemaleNames[$seq % count($guardianFemaleNames)]
                    : $guardianMaleNames[$seq % count($guardianMaleNames)];
                $guardianLast = $isMotherGuardian
                    ? "{$maternal} ".$surnames[($maternalIdx + 11) % count($surnames)]
                    : "{$paternal} ".$surnames[($paternalIdx + 13) % count($surnames)];
                $guardianName = "{$guardianFirst} {$guardianLast}";
                $guardianRel = $isMotherGuardian ? 'MADRE' : 'PADRE';
                $guardianDni = (string) (43100000 + $seq);

                $emailSlug = strtolower(substr($firstName, 0, 1).$paternal.$seq);
                $guardianEmailSlug = strtolower($guardianFirst.'.'.$paternal.$seq);

                $studentsToInsert[] = [
                    'code' => $code,
                    'document_type' => 'DNI',
                    'document_number' => $dni,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'birth_date' => $birthDate,
                    'gender' => $isFemale ? 'FEMALE' : 'MALE',
                    'address' => "{$street} {$houseNum}, {$district}",
                    'phone' => sprintf('98%07d', 1000000 + $seq),
                    'email' => "{$emailSlug}@educa.pe",
                    'status' => StudentStatus::Active->value,
                    'guardian_name' => $guardianName,
                    'guardian_relationship' => $guardianRel,
                    'guardian_phone' => sprintf('99%07d', 2000000 + $seq),
                    'guardian_document_number' => $guardianDni,
                    'guardian_email' => "{$guardianEmailSlug}@gmail.com",
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ];

                $classroomAssignmentByDni[$dni] = [
                    'classroom_id' => $classroom->id,
                    'code' => $code,
                ];

                $seq++;
            }
        }

        if (empty($studentsToInsert)) {
            // Ensure any existing active students without QR receive one
            $this->ensureAllActiveStudentsHaveQr($admin->id, $nowUtc);

            return;
        }

        foreach (array_chunk($studentsToInsert, 250) as $chunk) {
            DB::table('students')->insertOrIgnore($chunk);
        }

        $insertedStudents = Student::query()
            ->whereIn('document_number', array_keys($classroomAssignmentByDni))
            ->get(['id', 'document_number', 'code']);

        $enrollmentsToInsert = [];
        foreach ($insertedStudents as $st) {
            $meta = $classroomAssignmentByDni[$st->document_number] ?? null;
            if (! $meta) {
                continue;
            }

            $enrollmentsToInsert[] = [
                'student_id' => $st->id,
                'classroom_id' => $meta['classroom_id'],
                'school_year_id' => $year->id,
                'status' => EnrollmentStatus::Active->value,
                'enrolled_at' => '2026-03-01',
                'withdrawn_at' => null,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ];
        }

        foreach (array_chunk($enrollmentsToInsert, 300) as $chunk) {
            DB::table('student_enrollments')->insertOrIgnore($chunk);
        }

        $this->ensureAllActiveStudentsHaveQr($admin->id, $nowUtc);
    }

    protected function ensureAllActiveStudentsHaveQr(int $adminId, string $nowUtc): void
    {
        $missingQrStudents = Student::query()
            ->where('status', StudentStatus::Active)
            ->whereDoesntHave('activeQrCode')
            ->get(['id', 'code']);

        if ($missingQrStudents->isEmpty()) {
            return;
        }

        $qrRows = [];
        foreach ($missingQrStudents as $st) {
            $qrRows[] = [
                'student_id' => $st->id,
                'token_hash' => hash('sha256', "educa-seeded-qr-token-{$st->id}-{$st->code}"),
                'status' => QrCodeStatus::ACTIVE->value,
                'issued_at' => $nowUtc,
                'expires_at' => null,
                'created_by' => $adminId,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ];
        }

        foreach (array_chunk($qrRows, 300) as $chunk) {
            DB::table('student_qr_codes')->insertOrIgnore($chunk);
        }
    }

    protected function inferBirthYearForClassroom(Classroom $classroom): int
    {
        $levelCode = mb_strtoupper((string) $classroom->educationalLevel?->code, 'UTF-8');
        $gradeNum = (int) (preg_replace('/[^0-9]/', '', (string) $classroom->grade) ?: 1);

        if ($levelCode === 'INI' || str_contains(mb_strtoupper((string) $classroom->educationalLevel?->name, 'UTF-8'), 'INICIAL')) {
            return max(2020, 2026 - max(3, min(5, $gradeNum)));
        }

        if ($levelCode === 'SEC' || str_contains(mb_strtoupper((string) $classroom->educationalLevel?->name, 'UTF-8'), 'SECUNDARIA')) {
            return 2014 - max(1, min(5, $gradeNum));
        }

        // Primaria (1.º = ~2019, 6.º = ~2014)
        return 2020 - max(1, min(6, $gradeNum));
    }
}
