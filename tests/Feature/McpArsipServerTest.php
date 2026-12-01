<?php

use App\Http\Middleware\RequirePersonalAccessToken;
use App\Mcp\Servers\ApsmArsipServer;
use App\Mcp\Tools\CariSurat;
use App\Mcp\Tools\DaftarBerkas;
use App\Mcp\Tools\DetailSurat;
use App\Mcp\Tools\IsiBerkas;
use App\Mcp\Tools\ReferensiArsip;
use App\Mcp\Tools\StatistikArsip;
use App\Mcp\Tools\SuratBelumDiberkaskan;
use App\Models\Access;
use App\Models\AlihMediaStatus;
use App\Models\Classification;
use App\Models\Digital;
use App\Models\Filelist;
use App\Models\Incoming;
use App\Models\Outcoming;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(config('documents.disk'));
});

it('searches letters by year and keyword and returns safe detail links', function () {
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'TU.01',
        'keterangan' => 'Ketatausahaan',
    ]);
    $filelist = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Berkas Undangan',
        'status_id' => $status->getKey(),
    ]);
    $letter = Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 1,
        'nomor_surat' => 'UND/001',
        'pengirim' => 'Badan Koordinasi',
        'perihal' => 'Undangan rapat koordinasi',
        'tahun' => now()->year,
        'filelist_id' => $filelist->getKey(),
    ]);
    Incoming::factory()->create([
        'tanggal_diterima' => now()->subYear()->toDateString(),
        'nomor_agenda' => 2,
        'nomor_surat' => 'UND/002',
        'perihal' => 'Undangan tahun lalu',
        'tahun' => now()->subYear()->year,
    ]);

    $response = ApsmArsipServer::tool(CariSurat::class, [
        'jenis' => 'masuk',
        'tahun' => now()->year,
        'kata_kunci' => 'Undangan',
    ]);

    $response
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($letter, $filelist): void {
            $json->where('total', 1)
                ->where('tahun', now()->year)
                ->where('hasil.0.id', $letter->getKey())
                ->where('hasil.0.berkas.id', $filelist->getKey())
                ->where(
                    'hasil.0.detail_url',
                    route('surat.detailItem', ['jenis' => 'masuk', 'idSurat' => $letter->getKey()])
                )
                ->etc();
        })
        ->assertDontSee('url_watermarked')
        ->assertDontSee('dokumen/')
        ->assertDontSee('deleted_by_user_id');
});

it('paginates letter search results', function () {
    Incoming::factory()->create([
        'tanggal_diterima' => now()->subDays(3)->toDateString(),
        'nomor_agenda' => 101,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);
    Incoming::factory()->create([
        'tanggal_diterima' => now()->subDays(2)->toDateString(),
        'nomor_agenda' => 102,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);
    Incoming::factory()->create([
        'tanggal_diterima' => now()->subDay()->toDateString(),
        'nomor_agenda' => 103,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);

    ApsmArsipServer::tool(CariSurat::class, [
        'jenis' => 'masuk',
        'tahun' => now()->year,
        'limit' => 1,
        'offset' => 1,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json): void {
            $json->where('total', 3)
                ->where('offset', 1)
                ->where('limit', 1)
                ->where('terpotong', true)
                ->where('hasil.0.nomor_agenda', 102)
                ->has('hasil', 1)
                ->etc();
        });

    ApsmArsipServer::tool(CariSurat::class, [
        'jenis' => 'masuk',
        'tahun' => now()->year,
        'limit' => 1,
        'offset' => 2,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json): void {
            $json->where('offset', 2)
                ->where('terpotong', false)
                ->where('hasil.0.nomor_agenda', 101)
                ->etc();
        });
});

it('returns detail and excludes soft deleted letters', function () {
    $access = Access::create(['sifat_akses' => 'Biasa']);
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'HK.02',
        'keterangan' => 'Hukum',
    ]);
    $filelist = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Berkas Hukum',
        'status_id' => $status->getKey(),
    ]);
    $letter = Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 10,
        'tahun' => now()->year,
        'access_id' => $access->getKey(),
        'filelist_id' => $filelist->getKey(),
    ]);

    ApsmArsipServer::tool(DetailSurat::class, [
        'jenis' => 'masuk',
        'id' => $letter->getKey(),
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($letter, $access, $filelist): void {
            $json->where('surat.id', $letter->getKey())
                ->where('surat.sifat_akses', $access->sifat_akses)
                ->where('surat.berkas.id', $filelist->getKey())
                ->where('surat.is_alih_media_locked', false)
                ->where('surat.punya_watermark', false)
                ->etc();
        })
        ->assertDontSee('url_watermarked');

    $letter->delete();

    ApsmArsipServer::tool(DetailSurat::class, [
        'jenis' => 'masuk',
        'id' => $letter->getKey(),
    ])->assertHasErrors(['tidak ditemukan']);
});

it('lists filelists and their contents with counts', function () {
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'PR.03',
        'keterangan' => 'Program',
    ]);
    $filelist = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Berkas Program',
        'status_id' => $status->getKey(),
    ]);
    $incoming = Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 20,
        'tahun' => now()->year,
        'filelist_id' => $filelist->getKey(),
    ]);
    $outcoming = Outcoming::factory()->create([
        'tanggal_surat' => now()->toDateString(),
        'tahun' => now()->year,
        'filelist_id' => $filelist->getKey(),
    ]);

    ApsmArsipServer::tool(DaftarBerkas::class, ['q' => 'Program'])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($filelist): void {
            $json->where('total', 1)
                ->where('berkas.0.id', $filelist->getKey())
                ->where('berkas.0.jumlah_surat_masuk', 1)
                ->where('berkas.0.jumlah_surat_keluar', 1)
                ->etc();
        });

    ApsmArsipServer::tool(IsiBerkas::class, ['id' => $filelist->getKey()])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($filelist, $incoming, $outcoming): void {
            $json->where('berkas.id', $filelist->getKey())
                ->where('offset', 0)
                ->where('limit', 100)
                ->where('total_masuk', 1)
                ->where('total_keluar', 1)
                ->where('terpotong', false)
                ->where('surat_masuk.0.id', $incoming->getKey())
                ->where('surat_keluar.0.id', $outcoming->getKey())
                ->etc();
        });
});

it('paginates content inside a filelist', function () {
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'PG.01',
        'keterangan' => 'Pagination',
    ]);
    $filelist = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Berkas Banyak Surat',
        'status_id' => $status->getKey(),
    ]);
    $letters = collect([
        Incoming::factory()->create([
            'tanggal_diterima' => now()->subDays(3)->toDateString(),
            'nomor_agenda' => 61,
            'tahun' => now()->year,
            'filelist_id' => $filelist->getKey(),
        ]),
        Incoming::factory()->create([
            'tanggal_diterima' => now()->subDays(2)->toDateString(),
            'nomor_agenda' => 62,
            'tahun' => now()->year,
            'filelist_id' => $filelist->getKey(),
        ]),
        Incoming::factory()->create([
            'tanggal_diterima' => now()->subDay()->toDateString(),
            'nomor_agenda' => 63,
            'tahun' => now()->year,
            'filelist_id' => $filelist->getKey(),
        ]),
    ]);

    ApsmArsipServer::tool(IsiBerkas::class, [
        'id' => $filelist->getKey(),
        'limit' => 1,
        'offset' => 1,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($letters): void {
            $json->where('total_masuk', 3)
                ->where('offset', 1)
                ->where('limit', 1)
                ->where('terpotong', true)
                ->where('surat_masuk.0.id', $letters[1]->getKey())
                ->has('surat_masuk', 1)
                ->etc();
        });

    ApsmArsipServer::tool(IsiBerkas::class, [
        'id' => $filelist->getKey(),
        'limit' => 1,
        'offset' => 2,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($letters): void {
            $json->where('total_masuk', 3)
                ->where('offset', 2)
                ->where('terpotong', false)
                ->where('surat_masuk.0.id', $letters[2]->getKey())
                ->etc();
        });
});

it('paginates filelists', function () {
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'PG.02',
        'keterangan' => 'Pagination Berkas',
    ]);
    Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Alpha',
        'status_id' => $status->getKey(),
    ]);
    $second = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Beta',
        'status_id' => $status->getKey(),
    ]);

    ApsmArsipServer::tool(DaftarBerkas::class, ['limit' => 1, 'offset' => 1])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($second): void {
            $json->where('total', 2)
                ->where('offset', 1)
                ->where('limit', 1)
                ->where('terpotong', false)
                ->where('berkas.0.id', $second->getKey())
                ->has('berkas', 1)
                ->etc();
        });
});

it('returns statistics for the selected year only', function () {
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $classification = Classification::create([
        'kode_klasifikasi' => 'KU.04',
        'keterangan' => 'Keuangan',
    ]);
    $filelist = Filelist::create([
        'classification_id' => $classification->getKey(),
        'nama_berkas' => 'Berkas Permanen',
        'status_id' => $status->getKey(),
        'keterangan_akhir' => 'Permanen',
    ]);
    Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 30,
        'tahun' => now()->year,
        'filelist_id' => $filelist->getKey(),
    ]);
    Outcoming::factory()->create([
        'tanggal_surat' => now()->toDateString(),
        'tahun' => now()->year,
    ]);
    Incoming::factory()->create([
        'tanggal_diterima' => now()->subYear()->toDateString(),
        'nomor_agenda' => 31,
        'tahun' => now()->subYear()->year,
    ]);
    Digital::factory()->create();

    ApsmArsipServer::tool(StatistikArsip::class, ['tahun' => now()->year])
        ->assertOk()
        ->assertStructuredContent(function ($json): void {
            $json->where('tahun', now()->year)
                ->where('surat.masuk', 1)
                ->where('surat.keluar', 1)
                ->where('surat.digital', 1)
                ->where('berkas.aktif', 1)
                ->where('alih_media.menunggu', 1)
                ->where('pekerjaan.surat_belum_diberkaskan', 1)
                ->etc();
        });
});

it('lists pending filing letters without srikandi', function () {
    Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 40,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);
    Incoming::factory()->srikandi()->create([
        'tanggal_diterima' => now()->toDateString(),
        'tahun' => now()->year,
    ]);

    ApsmArsipServer::tool(SuratBelumDiberkaskan::class, [
        'tahun' => now()->year,
        'jenis' => 'masuk',
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json): void {
            $json->where('total', 1)
                ->where('hasil.0.jenis', 'masuk')
                ->where('hasil.0.is_srikandi', false)
                ->etc();
        });
});

it('paginates pending filing letters across both types', function () {
    Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 70,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);
    $older = Incoming::factory()->create([
        'tanggal_diterima' => now()->subDay()->toDateString(),
        'nomor_agenda' => 71,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);
    $outgoing = Outcoming::factory()->create([
        'tanggal_surat' => now()->toDateString(),
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);

    ApsmArsipServer::tool(SuratBelumDiberkaskan::class, [
        'tahun' => now()->year,
        'jenis' => 'semua',
        'limit' => 1,
        'offset' => 1,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($older): void {
            $json->where('total', 3)
                ->where('offset', 1)
                ->where('terpotong', true)
                ->where('hasil.0.id', $older->getKey())
                ->has('hasil', 1)
                ->etc();
        });

    ApsmArsipServer::tool(SuratBelumDiberkaskan::class, [
        'tahun' => now()->year,
        'jenis' => 'semua',
        'limit' => 1,
        'offset' => 2,
    ])
        ->assertOk()
        ->assertStructuredContent(function ($json) use ($outgoing): void {
            $json->where('offset', 2)
                ->where('terpotong', false)
                ->where('hasil.0.id', $outgoing->getKey())
                ->etc();
        });
});

it('returns every reference category', function () {
    $classification = Classification::create([
        'kode_klasifikasi' => 'REF.01',
        'keterangan' => 'Referensi',
    ]);
    $access = Access::create(['sifat_akses' => 'Biasa']);
    $status = Status::create(['nama_status' => Status::ACTIVE]);
    $alihMedia = AlihMediaStatus::create(['nama_status' => 'Diproses']);

    foreach ([
        'klasifikasi' => ['kode_klasifikasi' => $classification->kode_klasifikasi],
        'sifat_akses' => ['sifat_akses' => $access->sifat_akses],
        'status_berkas' => ['nama_status' => $status->nama_status],
        'status_alih_media' => ['nama_status' => $alihMedia->nama_status],
    ] as $category => $expected) {
        ApsmArsipServer::tool(ReferensiArsip::class, ['kategori' => $category])
            ->assertOk()
            ->assertStructuredContent(function ($json) use ($expected): void {
                foreach ($expected as $key => $value) {
                    $json->where("data.0.{$key}", $value);
                }

                $json->etc();
            });
    }
});

it('defaults to the current year and rejects years outside the allowed range', function () {
    Incoming::factory()->create([
        'tanggal_diterima' => now()->toDateString(),
        'nomor_agenda' => 50,
        'tahun' => now()->year,
        'filelist_id' => null,
    ]);

    ApsmArsipServer::tool(CariSurat::class, ['jenis' => 'masuk'])
        ->assertOk()
        ->assertStructuredContent(function ($json): void {
            $json->where('tahun', now()->year)->where('total', 1)->etc();
        });

    ApsmArsipServer::tool(CariSurat::class, [
        'jenis' => 'masuk',
        'tahun' => now()->addYear()->year,
    ])->assertHasErrors(['Tahun']);
});

it('protects the MCP endpoint with sanctum and the arsip read ability', function () {
    $user = User::factory()->create();

    $this->postJson('/mcp/apsm', mcpInitializePayload())->assertUnauthorized();

    $withoutAbility = $user->createToken('Tanpa baca arsip', ['surat:create'])->plainTextToken;

    $this->withToken($withoutAbility)
        ->postJson('/mcp/apsm', mcpInitializePayload())
        ->assertForbidden();

    $this->app['auth']->forgetGuards();

    $token = $user->createToken('MCP', ['arsip:read'])->plainTextToken;

    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'Accept' => 'application/json, text/event-stream',
    ])
        ->postJson('/mcp/apsm', mcpInitializePayload())
        ->assertOk()
        ->assertJsonPath('result.serverInfo.name', 'APSM Arsip');

    $route = collect(Route::getRoutes()->getRoutes())
        ->first(fn ($route) => $route->uri() === 'mcp/apsm' && in_array('POST', $route->methods(), true));

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())
        ->toContain('auth:sanctum')
        ->toContain(RequirePersonalAccessToken::class)
        ->toContain('abilities:arsip:read')
        ->toContain('throttle:api');
});

/**
 * @return array<string, mixed>
 */
function mcpInitializePayload(): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-06-18',
            'capabilities' => [],
            'clientInfo' => [
                'name' => 'pest',
                'version' => '1.0.0',
            ],
        ],
    ];
}
