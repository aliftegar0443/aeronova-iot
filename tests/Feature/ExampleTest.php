<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('guests can open the public application landing page', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertViewIs('welcome');
});
