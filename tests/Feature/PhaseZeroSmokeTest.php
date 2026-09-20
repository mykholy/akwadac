<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('database connects to postgresql', function () {
    $result = DB::select('SELECT 1 as connected');
    expect($result)->not->toBeEmpty();
    expect($result[0]->connected)->toBe(1);
});

test('unauthenticated root request redirects to login', function () {
    $response = $this->get('/');
    $response->assertRedirect('/login');

    $loginResponse = $this->get('/login');
    $loginResponse->assertStatus(200);
    $loginResponse->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
});

test('filament admin login route is reachable', function () {
    $response = $this->get('/admin/login');
    $response->assertStatus(200);
});
