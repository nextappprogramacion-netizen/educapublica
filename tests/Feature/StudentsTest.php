<?php

use App\Models\User;

test('guests are redirected to the login page from students management', function () {
    $response = $this->get(route('students.index'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit students management page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('students.index'));
    $response->assertOk();
});
