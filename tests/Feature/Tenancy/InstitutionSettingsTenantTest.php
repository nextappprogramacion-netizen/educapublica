<?php

use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('settings and logo changes affect only the active institution', function (): void {
    $disk = Storage::fake('public');
    $disk->put('institution/logo/a.png', 'logo A');
    $disk->put('institution/logo/b.png', 'logo B');
    $attributes = ['country' => 'PERU', 'address' => 'DIR', 'is_active' => true];
    $schoolA = Institution::create($attributes + ['name' => 'COLEGIO A', 'logo_path' => 'institution/logo/a.png']);
    $schoolB = Institution::create($attributes + ['name' => 'COLEGIO B', 'logo_path' => 'institution/logo/b.png']);
    $director = User::factory()->create();
    grantMembership($director, $schoolB);

    $this->actingAs($director)->get('/institutional/settings')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('institutional/Settings')
        ->where('institution.id', $schoolB->id)
        ->where('institution.logo_url', $disk->url('institution/logo/b.png'))
        ->where('canManage', true));

    $this->withSession([ResolveTenant::SESSION_KEY => $schoolA->id])
        ->get('/institutional/settings')->assertForbidden();

    $payload = ['name' => 'COLEGIO B ACTUALIZADO', 'country' => 'PERU', 'address' => 'DIR', 'is_active' => false];
    $this->withSession([ResolveTenant::SESSION_KEY => $schoolA->id])
        ->post('/institutional/settings', $payload)->assertForbidden();

    $this->post('/institutional/settings', $payload + [
        'institution_id' => $schoolA->id,
        'logo' => UploadedFile::fake()->image('logo.png'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $schoolB->refresh();
    $logo = $schoolB->logo_path;
    expect($schoolB->name)->toBe('COLEGIO B ACTUALIZADO')
        ->and($schoolB->is_active)->toBeTrue()
        ->and($logo)->toStartWith("institutions/{$schoolB->id}/logo/");
    $disk->assertExists($logo);
    $disk->assertMissing('institution/logo/b.png');
    $this->assertDatabaseHas('institutional_audits', ['action' => 'UPDATE_INSTITUTION', 'institution_id' => $schoolB->id]);

    $this->delete('/institutional/settings/logo')->assertRedirect()->assertSessionHasNoErrors();
    expect($schoolB->refresh()->logo_path)->toBeNull()
        ->and($schoolA->refresh()->name)->toBe('COLEGIO A')
        ->and($schoolA->logo_path)->toBe('institution/logo/a.png')
        ->and($disk->get($schoolA->logo_path))->toBe('logo A');
    $disk->assertMissing($logo);
    $this->assertDatabaseHas('institutional_audits', ['action' => 'DELETE_INSTITUTION_LOGO', 'institution_id' => $schoolB->id]);
});
