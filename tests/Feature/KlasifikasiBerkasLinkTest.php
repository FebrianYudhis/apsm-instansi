<?php

use App\Models\Classification;
use App\Models\Filelist;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    Status::create(['id' => 1, 'nama_status' => Status::ACTIVE]);

    $this->classification = Classification::create([
        'kode_klasifikasi' => 'TU.01',
        'keterangan' => 'Tata Usaha',
    ]);

    $this->otherClassification = Classification::create([
        'kode_klasifikasi' => 'HK.99',
        'keterangan' => 'Hukum',
    ]);

    $this->filelist = Filelist::create([
        'classification_id' => $this->classification->id,
        'nama_berkas' => 'Berkas Tata Usaha',
        'status_id' => 1,
        'retensi_aktif' => 1,
        'retensi_inaktif' => 1,
        'keterangan_akhir' => 'Permanen',
    ]);

    Filelist::create([
        'classification_id' => $this->otherClassification->id,
        'nama_berkas' => 'Berkas Hukum',
        'status_id' => 1,
        'retensi_aktif' => 1,
        'retensi_inaktif' => 1,
        'keterangan_akhir' => 'Permanen',
    ]);

    $this->withActiveYear(2026)->actingAs($this->user);
});

it('links each classification to its filelists', function () {
    $response = $this->get(route('surat.klasifikasi'), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk();

    expect($response->getContent())
        ->toContain('kode_klasifikasi=TU.01')
        ->toContain('Lihat Berkas');
});

it('shows an active classification filter notice on the filelists page', function () {
    $this->get(route('surat.berkas', ['kode_klasifikasi' => 'TU.01']))
        ->assertOk()
        ->assertSee('kode klasifikasi')
        ->assertSee('TU.01')
        ->assertSee('Hapus Filter');
});

it('filters filelists by the selected classification', function () {
    $this->get(route('surat.berkas', ['kode_klasifikasi' => 'TU.01']), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.nama_berkas', 'Berkas Tata Usaha');
});
