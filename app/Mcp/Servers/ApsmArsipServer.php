<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CariSurat;
use App\Mcp\Tools\DaftarBerkas;
use App\Mcp\Tools\DetailSurat;
use App\Mcp\Tools\IsiBerkas;
use App\Mcp\Tools\ReferensiArsip;
use App\Mcp\Tools\StatistikArsip;
use App\Mcp\Tools\SuratBelumDiberkaskan;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('APSM Arsip')]
#[Version('0.1.0')]
#[Instructions(
    'Server ini hanya untuk membaca data arsip APSM Instansi. '
    .'Gunakan cari_surat untuk menemukan surat, detail_surat untuk metadata lengkap, '
    .'daftar_berkas dan isi_berkas untuk pemberkasan, statistik_arsip untuk angka ringkas, '
    .'surat_belum_diberkaskan untuk pekerjaan pemberkasan, dan referensi_arsip untuk data master. '
    .'Tahun default adalah tahun berjalan; tahun harus berada dalam rentang yang diizinkan aplikasi. '
    .'Jangan mengarang data yang tidak dikembalikan tool. '
    .'Tool tidak mengembalikan isi PDF; gunakan detail_url untuk membuka halaman aplikasi.'
)]
class ApsmArsipServer extends Server
{
    /**
     * @var array<int, class-string>
     */
    protected array $tools = [
        CariSurat::class,
        DetailSurat::class,
        DaftarBerkas::class,
        IsiBerkas::class,
        StatistikArsip::class,
        SuratBelumDiberkaskan::class,
        ReferensiArsip::class,
    ];

    /**
     * @var array<int, class-string>
     */
    protected array $resources = [];

    /**
     * @var array<int, class-string>
     */
    protected array $prompts = [];
}
