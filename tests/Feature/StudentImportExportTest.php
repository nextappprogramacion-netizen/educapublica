<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentImportBatch;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->level = EducationalLevel::firstOrCreate(['code' => 'PRI'], ['name' => 'Primaria']);
    $this->year = SchoolYear::firstOrCreate(['name' => '2026'], [
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'is_active' => true,
    ]);

    $this->classroom = Classroom::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'grade' => '1.º grado', 'section' => 'A'],
        ['is_active' => true]
    );
});

test('can download the excel import template', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('students.import.template'));
    $response->assertOk();
    $response->assertHeader('content-disposition');
});

test('can export student list to excel', function () {
    $this->actingAs($this->admin);

    $student = Student::create([
        'code' => 'ALU-EXP-01',
        'first_name' => 'Alumno',
        'last_name' => 'Exportable',
    ]);

    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    $student->forceFill(['institution_id' => $school->id])->save();
    $response = $this->get(route('students.export'));
    $response->assertOk();
    $response->assertHeader('content-disposition');
});

test('can preview and confirm excel import with validation and batch logging', function () {
    $this->actingAs($this->admin);

    // Create a real spreadsheet file using PhpSpreadsheet
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    // Headers
    $sheet->fromArray([
        ['codigo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'fecha_nacimiento', 'sexo', 'direccion', 'telefono', 'email', 'nivel', 'grado', 'seccion', 'anio_escolar'],
        ['ALU-IMP-001', 'Rodrigo', 'Paz Soldán', 'DNI', '88776655', '2016-05-12', 'MALE', 'Calle 1', '999111222', 'rodrigo@example.com', 'Primaria', '1.º grado', 'A', '2026'],
        ['', 'Valeria', 'Ríos Ramos', 'DNI', '88776656', '2016-09-20', 'FEMALE', 'Calle 2', '999333444', 'valeria@example.com', 'Primaria', '1.º grado', 'A', '2026'],
        ['ALU-ERR-001', '', 'Sin Nombre', 'DNI', '99887711', '', '', '', '', '', '', '', '', ''], // Invalid row (missing first name)
    ]);

    $tempFile = tempnam(sys_get_temp_dir(), 'test_import_').'.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tempFile);

    $uploadedFile = new UploadedFile($tempFile, 'test_students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    // 1. Preview
    $previewResponse = $this->post(route('students.import.preview'), [
        'file' => $uploadedFile,
    ]);

    $previewResponse->assertOk();
    $previewData = $previewResponse->json();

    expect($previewData['total_rows'])->toBe(3)
        ->and($previewData['valid_rows_count'])->toBe(2)
        ->and($previewData['error_rows_count'])->toBe(1);

    // 2. Confirm import
    $confirmResponse = $this->postJson(route('students.import.confirm'), [
        'temp_path' => $previewData['temp_path'],
        'original_filename' => 'test_students.xlsx',
    ]);

    $confirmResponse->assertOk();

    // Verify imported students
    $student1 = Student::where('code', 'ALU-IMP-001')->first();
    expect($student1)->not->toBeNull()
        ->and($student1->first_name)->toBe('RODRIGO')
        ->and($student1->last_name)->toBe('PAZ SOLDÁN');

    $student2 = Student::where('document_number', '88776656')->first();
    expect($student2)->not->toBeNull()
        ->and($student2->first_name)->toBe('VALERIA')
        ->and($student2->code)->toStartWith('ALU-'); // Auto-generated code

    // Verify batch log
    $batch = StudentImportBatch::latest()->first();
    expect($batch)->not->toBeNull()
        ->and($batch->total_rows)->toBe(3)
        ->and($batch->imported_rows)->toBe(2)
        ->and($batch->rejected_rows)->toBe(1)
        ->and($batch->status)->toBe('COMPLETED');

    // 3. Download errors excel (both legacy and primary institutional routes)
    $errorsResponse = $this->get(route('students.import.errors', $batch));
    $errorsResponse->assertOk();
    $errorsResponse->assertHeader('content-disposition');

    $this->get(route('institutional.students.import'))->assertOk();
    $this->get(route('students.import.index'))->assertRedirect(route('institutional.students.import'));
    $this->get(route('institutional.students.import.template'))->assertOk();
    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    $this->get(route('institutional.students.export'))->assertOk();
    $this->get(route('institutional.students.import.errors', $batch))->assertOk();

    @unlink($tempFile);
});
