<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Filelist;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('isi_berkas')]
#[Description(
    'Menampilkan satu berkas beserta surat masuk dan surat keluar yang ada di dalamnya. '
    .'Gunakan offset dan limit (maksimal 100) untuk halaman berikutnya. Tidak membaca isi PDF.'
)]
class IsiBerkas extends Tool
{
    use InteractsWithArsip;

    private const MAX_LIMIT = 100;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'id' => ['required', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $limit = $this->limitFrom($data, self::MAX_LIMIT, self::MAX_LIMIT);
        $offset = $this->offsetFrom($data);

        $filelist = Filelist::query()
            ->with([
                'classification:id,kode_klasifikasi,keterangan',
                'status:id,nama_status',
                'alihMediaStatus:id,nama_status',
            ])
            ->withCount(['incomings', 'outcomings'])
            ->find((int) $data['id']);

        if ($filelist === null) {
            return Response::error('Berkas dengan id tersebut tidak ditemukan.');
        }

        $incomings = $filelist->incomings()
            ->with('filelist:id,nama_berkas')
            ->orderBy('tanggal_diterima')
            ->orderBy('nomor_agenda')
            ->offset($offset)
            ->limit($limit)
            ->get();

        $outcomings = $filelist->outcomings()
            ->with('filelist:id,nama_berkas')
            ->orderBy('tanggal_surat')
            ->offset($offset)
            ->limit($limit)
            ->get();

        $totalMasuk = (int) $filelist->incomings_count;
        $totalKeluar = (int) $filelist->outcomings_count;

        return Response::structured([
            'berkas' => [
                ...$this->filelistRow($filelist),
                'is_alih_media_locked' => $filelist->isAlihMediaLocked(),
            ],
            'offset' => $offset,
            'limit' => $limit,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'terpotong' => $offset + $incomings->count() < $totalMasuk
                || $offset + $outcomings->count() < $totalKeluar,
            'surat_masuk' => $incomings
                ->map(fn ($letter): array => $this->letterRow($letter, 'masuk'))
                ->all(),
            'surat_keluar' => $outcomings
                ->map(fn ($letter): array => $this->letterRow($letter, 'keluar'))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->min(1)
                ->required()
                ->description('ID berkas.'),
            'limit' => $schema->integer()
                ->min(1)
                ->max(100)
                ->default(100)
                ->description('Jumlah maksimal surat per jenis.'),
            'offset' => $schema->integer()
                ->min(0)
                ->default(0)
                ->description('Jumlah surat per jenis yang dilewati untuk halaman berikutnya.'),
        ];
    }
}
