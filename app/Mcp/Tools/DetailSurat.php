<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Digital;
use App\Models\Incoming;
use App\Models\Outcoming;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('detail_surat')]
#[Description(
    'Menampilkan metadata lengkap satu surat: data surat, sifat akses, berkas, klasifikasi, '
    .'status alih media, dan detail_url. Tidak membaca isi PDF.'
)]
class DetailSurat extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'jenis' => ['required', 'in:masuk,keluar,digital'],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $type = (string) $data['jenis'];
        $id = (int) $data['id'];
        $letter = $this->findLetter($type, $id);

        if ($letter === null) {
            return Response::error("Surat {$type} dengan id {$id} tidak ditemukan.");
        }

        $row = $this->letterRow($letter, $type);
        $row['dibuat_pada'] = $letter->created_at?->toISOString();
        $row['diperbarui_pada'] = $letter->updated_at?->toISOString();

        if ($type !== 'digital') {
            $row['sifat_akses'] = $letter->access?->sifat_akses;
            $row['is_alih_media_locked'] = $letter->isAlihMediaLocked();
            $row['punya_watermark'] = ! empty($letter->url_watermarked);
            $row['berkas'] = $letter->filelist === null
                ? null
                : $this->filelistRow($letter->filelist);
        }

        return Response::structured(['surat' => $row]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'jenis' => $schema->string()
                ->enum(['masuk', 'keluar', 'digital'])
                ->required()
                ->description('Jenis surat.'),
            'id' => $schema->integer()
                ->min(1)
                ->required()
                ->description('ID surat pada tabel jenis tersebut.'),
        ];
    }

    private function findLetter(string $type, int $id): ?Model
    {
        return match ($type) {
            'masuk' => Incoming::query()
                ->with([
                    'filelist.classification',
                    'filelist.status',
                    'filelist.alihMediaStatus',
                    'access',
                ])
                ->find($id),
            'keluar' => Outcoming::query()
                ->with([
                    'filelist.classification',
                    'filelist.status',
                    'filelist.alihMediaStatus',
                    'access',
                ])
                ->find($id),
            default => Digital::query()->find($id),
        };
    }
}
