<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;

test('guests are redirected to the login page from students management', function () {
    $response = $this->get(route('students.index'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit primary institutional students page and legacy route redirects', function () {
    $user = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);
    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($user, $school);
    $this->actingAs($user);

    $this->get(route('institutional.students.index'))->assertOk();

    $this->get(route('students.index', ['search' => 'Ana']))
        ->assertRedirect(route('institutional.students.index', ['search' => 'Ana']));
});
