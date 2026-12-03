<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires authentication for the docs pages', function () {
    $this->get(route('docs.api'))->assertRedirect(route('login'));
    $this->get(route('docs.mcp'))->assertRedirect(route('login'));
    $this->get(route('docs.api.markdown'))->assertRedirect(route('login'));
    $this->get(route('docs.mcp.markdown'))->assertRedirect(route('login'));
});

it('shows the API documentation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('docs.api'))
        ->assertSuccessful()
        ->assertSee('Dokumentasi API Surat')
        ->assertSee('Panduan Pengisian')
        ->assertSee(route('api.v1.surat.masuk.store'))
        ->assertSee(route('api.v1.surat.keluar.store'))
        ->assertSee('surat:create');
});

it('shows the MCP documentation with every tool', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('docs.mcp'))
        ->assertSuccessful()
        ->assertSee('Dokumentasi MCP')
        ->assertSee('mcp:read')
        ->assertSee(url('/mcp'))
        ->assertSee('cari_surat')
        ->assertSee('detail_surat')
        ->assertSee('daftar_berkas')
        ->assertSee('isi_berkas')
        ->assertSee('statistik_arsip')
        ->assertSee('surat_belum_diberkaskan')
        ->assertSee('referensi_arsip');
});

it('serves the API documentation as markdown', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('docs.api.markdown'));

    $response->assertSuccessful();

    expect($response->headers->get('Content-Type'))->toContain('text/markdown');

    $content = $response->getContent();

    expect($content)
        ->toContain('# Dokumentasi API Surat')
        ->toContain('surat:create')
        ->toContain(route('api.v1.surat.masuk.store'))
        ->toContain('is_srikandi');
});

it('serves the MCP documentation as markdown with every tool', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('docs.mcp.markdown'));

    $response->assertSuccessful();

    expect($response->headers->get('Content-Type'))->toContain('text/markdown');

    $content = $response->getContent();

    expect($content)
        ->toContain('# Dokumentasi MCP')
        ->toContain('mcp:read')
        ->toContain('cari_surat')
        ->toContain('referensi_arsip');
});
