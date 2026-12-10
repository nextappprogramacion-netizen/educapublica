<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('teacher directory, photos, identity and tutor assignments belong to the active school', function () {
    Storage::fake('public');
    $payload = ['document_type' => 'DNI', 'document_number' => '12345678', 'first_name' => 'ANA', 'last_name' => 'LUZ', 'contract_type' => 'CONTRATADO', 'status' => 'ACTIVE'];
    foreach (['A', 'B'] as $key) {
        $school = Institution::create(['name' => "COLEGIO $key", 'country' => 'PERU', 'address' => 'DIR', 'is_active' => true]);
        $director = User::factory()->create();
        grantMembership($director, $school);
        $this->flushSession();
        $this->actingAs($director)->post('/institutional/teachers', $payload + ['photo' => UploadedFile::fake()->image('perfil.png')])->assertSessionHasNoErrors();
        $teacher = Teacher::where('institution_id', $school->id)->sole();
        expect($teacher->code)->toBe('ESC-104001')->and($teacher->photo_path)->toStartWith("institutions/{$school->id}/teachers/");
        Storage::disk('public')->assertExists($teacher->photo_path);
        $teachers[$key] = $teacher;
    }
    $this->post('/institutional/teachers', $payload + ['code' => $teacher->code])->assertSessionHasErrors(['code', 'document_number']);
    $this->get('/institutional/teachers')->assertInertia(fn (Assert $page) => $page->has('teachers', 1)->where('teachers.0.id', $teachers['B']->id));
    $url = '/institutional/teachers/'.$teachers['A']->id;
    $this->get("$url/edit")->assertNotFound();
    $this->put($url, $payload)->assertNotFound();
    $this->delete($url)->assertNotFound();

    $owner = $teachers['A']->institution_id;
    $level = DB::table('educational_levels')->insertGetId(['institution_id' => $owner, 'name' => 'PRIMARIA', 'code' => 'PRI']);
    $room = DB::table('classrooms')->insertGetId(['institution_id' => $owner, 'educational_level_id' => $level, 'grade' => '1RO', 'section' => 'A']);
    $this->post('/institutional/teachers', array_merge($payload, ['document_number' => '87654321', 'tutor_classroom_id' => $room]))->assertSessionHasErrors('tutor_classroom_id');
});
