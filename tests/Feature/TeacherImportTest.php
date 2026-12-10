<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Modules\InstitutionalManagement\Models\TeacherImportBatch;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->school = Institution::create(['name' => 'COLEGIO A', 'country' => 'PERU', 'address' => 'DIR', 'is_active' => true]);
    grantMembership($this->admin, $this->school);
    $this->level = EducationalLevel::firstOrCreate(['code' => 'SEC'], ['name' => 'Secundaria']);
    $this->shift = SchoolShift::firstOrCreate(
        ['code' => 'MANANA'],
        ['name' => 'Mañana', 'start_time' => '07:45:00', 'end_time' => '13:00:00', 'is_active' => true]
    );
    $this->level->forceFill(['institution_id' => $this->school->id])->save();
    $this->shift->forceFill(['institution_id' => $this->school->id])->save();
});

test('can view the teacher import page', function () {
    $this->actingAs($this->admin)
        ->get(route('institutional.teachers.import'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/teachers/Import')
            ->has('batches')
        );
});

test('unauthorized user cannot access teacher import endpoints', function () {
    $viewer = User::factory()->create([
        'role' => 'viewer',
        'permissions' => ['institution.view'],
    ]);

    $this->actingAs($viewer)
        ->get(route('institutional.teachers.import'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get(route('institutional.teachers.import.template'))
        ->assertForbidden();
});

test('can download the teacher excel import template', function () {
    $this->actingAs($this->admin)
        ->get(route('institutional.teachers.import.template'))
        ->assertOk()
        ->assertHeader('content-disposition');
});

test('can preview and confirm teacher excel import with validation and batch logging', function () {
    $this->actingAs($this->admin);

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->fromArray([
        ['codigo', 'titulo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'especialidad', 'nivel', 'turno', 'tipo_contrato', 'email', 'fecha_ingreso', 'horas_maximas', 'estado'],
        ['ESC-900001', 'Lic.', 'Sofía', 'Paredes León', 'DNI', '41112233', 'Matemática', 'Secundaria', 'Mañana', 'NOMBRADO', 'sofia@colegio.edu.pe', '2022-03-01', '30', 'ACTIVE'],
        ['', 'Prof.', 'Mateo', 'Rojas Díaz', 'DNI', '42223344', 'Historia', 'Secundaria', 'Mañana', 'CONTRATADO', 'mateo@colegio.edu.pe', '2024-03-01', '28', 'ACTIVO'],
        ['ESC-ERR-01', '', '', 'Sin Nombre', 'DNI', '123', 'Comunicación', 'Nivel Inexistente', 'Mañana', 'CONTRATADO', 'correo-invalido', '', '30', 'ACTIVE'],
    ]);

    $tempFile = tempnam(sys_get_temp_dir(), 'test_teacher_import_').'.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tempFile);

    $uploadedFile = new UploadedFile(
        $tempFile,
        'test_teachers.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    $previewResponse = $this->post(route('institutional.teachers.import.preview'), [
        'file' => $uploadedFile,
    ]);

    $previewResponse->assertOk();
    $previewData = $previewResponse->json();

    expect($previewData['total_rows'])->toBe(3)
        ->and($previewData['valid_rows_count'])->toBe(2)
        ->and($previewData['error_rows_count'])->toBe(1);

    $confirmResponse = $this->postJson(route('institutional.teachers.import.confirm'), [
        'temp_path' => $previewData['temp_path'],
        'original_filename' => 'test_teachers.xlsx',
    ]);

    $confirmResponse->assertOk();

    $teacher1 = Teacher::where('code', 'ESC-900001')->first();
    expect($teacher1)->not->toBeNull()
        ->and($teacher1->first_name)->toBe('SOFÍA')
        ->and($teacher1->last_name)->toBe('PAREDES LEÓN')
        ->and($teacher1->contract_type)->toBe('NOMBRADO')
        ->and($teacher1->educational_level_id)->toBe($this->level->id)
        ->and($teacher1->school_shift_id)->toBe($this->shift->id)
        ->and($teacher1->email)->toBe('sofia@colegio.edu.pe');

    $teacher2 = Teacher::where('document_number', '42223344')->first();
    expect($teacher2)->not->toBeNull()
        ->and($teacher2->code)->toStartWith('ESC-')
        ->and($teacher2->first_name)->toBe('MATEO')
        ->and($teacher2->max_weekly_hours)->toBe(28);

    $batch = TeacherImportBatch::latest()->first();
    expect($batch)->not->toBeNull()
        ->and($batch->total_rows)->toBe(3)
        ->and($batch->imported_rows)->toBe(2)
        ->and($batch->rejected_rows)->toBe(1)
        ->and($batch->status)->toBe('COMPLETED');

    $errorsResponse = $this->get(route('institutional.teachers.import.errors', $batch));
    $errorsResponse->assertOk();
    $errorsResponse->assertHeader('content-disposition');

    expect((int) $teacher1->institution_id)->toBe($this->school->id)
        ->and((int) $batch->institution_id)->toBe($this->school->id);
    $preview = fn () => $this->post(route('institutional.teachers.import.preview'), ['file' => $uploadedFile])->assertOk()->json();
    $duplicate = $preview();
    expect($duplicate['valid_rows_count'])->toBe(0);

    $other = Institution::create(['name' => 'COLEGIO B', 'country' => 'PERU', 'address' => 'DIR', 'is_active' => true]);
    $director = User::factory()->create();
    grantMembership($director, $other);
    $this->flushSession();
    $this->actingAs($director)->get(route('institutional.teachers.import.errors', $batch))->assertNotFound();
    $this->postJson(route('institutional.teachers.import.confirm'), ['temp_path' => $duplicate['temp_path'], 'original_filename' => 'docentes.xlsx'])->assertNotFound();
    foreach ([$this->level, $this->shift] as $model) {
        $model->replicate()->forceFill(['institution_id' => $other->id])->save();
    }
    $second = $preview();
    expect($second['valid_rows_count'])->toBe(2)
        ->and($second['temp_path'])->toStartWith("institutions/{$other->id}/imports/");
    $this->postJson(route('institutional.teachers.import.confirm'), ['temp_path' => $second['temp_path'], 'original_filename' => 'docentes.xlsx'])->assertOk();
    $this->assertDatabaseHas('teachers', ['institution_id' => $other->id, 'document_number' => '41112233']);
    $this->assertDatabaseHas('teacher_import_batches', ['institution_id' => $other->id, 'imported_rows' => 2]);

    @unlink($tempFile);
});
