<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Filelist;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('daftar_berkas')]
#[Description(
    'Menampilkan daftar berkas arsip beserta klasifikasi, status, retensi, status alih media, '
    .'dan jumlah surat masuk/keluar di dalamnya. Gunakan offset dan limit (maksimal 50) untuk halaman berikutnya.'
)]
class DaftarBerkas extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:100'],
            'keterangan_akhir' => ['nullable', 'in:Permanen,Musnah'],
            'alih_media_status' => ['nullable', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $limit = $this->limitFrom($data);
        $offset = $this->offsetFrom($data);
        $keyword = trim((string) ($data['q'] ?? ''));
        $status = trim((string) ($data['status'] ?? ''));
        $alihMediaStatus = trim((string) ($data['alih_media_status'] ?? ''));
        $classification = trim((string) ($data['kode_klasifikasi'] ?? ''));

        $query = Filelist::query()
            ->with([
                'classification:id,kode_klasifikasi,keterangan',
                'status:id,nama_status',
                'alihMediaStatus:id,nama_status',
            ])
            ->withCount(['incomings', 'outcomings']);

        if ($keyword !== '') {
            $query->where(function (Builder $query) use ($keyword): void {
                $query->where('nama_berkas', 'like', "%{$keyword}%")
                    ->orWhereHas('classification', function (Builder $query) use ($keyword): void {
                        $query->where('kode_klasifikasi', 'like', "%{$keyword}%")
                            ->orWhere('keterangan', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($status !== '') {
            $query->whereHas('status', fn (Builder $query) => $query->where('nama_status', $status));
        }

        if ($alihMediaStatus !== '') {
            $query->whereHas(
                'alihMediaStatus',
                fn (Builder $query) => $query->where('nama_status', $alihMediaStatus)
            );
        }

        if ($classification !== '') {
            $query->whereHas(
                'classification',
                fn (Builder $query) => $query->where('kode_klasifikasi', 'like', "%{$classification}%")
            );
        }

        if (($data['keterangan_akhir'] ?? null) !== null) {
            $query->where('keterangan_akhir', $data['keterangan_akhir']);
        }

        $query->orderBy('nama_berkas');
        $total = (clone $query)->count();
        $filelists = $query->offset($offset)->limit($limit)->get();

        return Response::structured([
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'terpotong' => $offset + $filelists->count() < $total,
            'berkas' => $filelists
                ->map(fn (Filelist $filelist): array => $this->filelistRow($filelist))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'q' => $schema->string()
                ->max(100)
                ->description('Cari pada nama berkas, kode klasifikasi, atau keterangan klasifikasi.'),
            'status' => $schema->string()
                ->max(100)
                ->description('Nama status berkas, misalnya Aktif atau Inaktif.'),
            'keterangan_akhir' => $schema->string()
                ->enum(['Permanen', 'Musnah'])
                ->description('Keterangan akhir retensi.'),
            'alih_media_status' => $schema->string()
                ->max(100)
                ->description('Nama status alih media.'),
            'kode_klasifikasi' => $schema->string()
                ->max(100)
                ->description('Filter kode klasifikasi secara parsial.'),
            'limit' => $schema->integer()
                ->min(1)
                ->max(50)
                ->default(20)
                ->description('Jumlah maksimal hasil.'),
            'offset' => $schema->integer()
                ->min(0)
                ->default(0)
                ->description('Jumlah hasil yang dilewati untuk halaman berikutnya.'),
        ];
    }
}
