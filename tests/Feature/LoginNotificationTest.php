<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('flashes an alert for failed login', function () {
    $this->from('/login')->post('/login', [
        'username' => 'tidak-ada',
        'password' => 'salah',
        'tahun' => now()->year,
    ])->assertRedirect('/login');

    $this->get('/login')
        ->assertOk()
        ->assertSee('Swal.fire', false)
        ->assertSee('Username atau Password Salah', false);
});

it('shows a welcome alert after a correct login', function () {
    $user = User::factory()->create();

    $this->from('/login')->post('/login', [
        'username' => $user->username,
        'password' => 'password',
        'tahun' => now()->year,
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Swal.fire', false)
        ->assertSee('Selamat datang', false);
});
