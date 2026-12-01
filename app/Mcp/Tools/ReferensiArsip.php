<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Access;
use App\Models\AlihMediaStatus;
use App\Models\Classification;
use App\Models\Status;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('referensi_arsip')]
#[Description(
    'Menampilkan data referensi arsip: klasifikasi, sifat akses, status berkas, atau status alih media.'
)]
class ReferensiArsip extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'kategori' => ['required', 'in:klasifikasi,sifat_akses,status_berkas,status_alih_media'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $category = (string) $data['kategori'];

        $items = match ($category) {
            'klasifikasi' => Classification::query()
                ->orderBy('kode_klasifikasi')
                ->get()
                ->map(fn (Classification $classification): array => [
                    'id' => $classification->getKey(),
                    'kode_klasifikasi' => $classification->kode_klasifikasi,
                    'keterangan' => $classification->keterangan,
                ]),
            'sifat_akses' => Access::query()
                ->orderBy('sifat_akses')
                ->get()
                ->map(fn (Access $access): array => [
                    'id' => $access->getKey(),
                    'sifat_akses' => $access->sifat_akses,
                ]),
            'status_berkas' => Status::query()
                ->orderBy('id')
                ->get()
                ->map(fn (Status $status): array => [
                    'id' => $status->getKey(),
                    'nama_status' => $status->nama_status,
                ]),
            default => AlihMediaStatus::query()
                ->orderBy('id')
                ->get()
                ->map(fn (AlihMediaStatus $status): array => [
                    'id' => $status->getKey(),
                    'nama_status' => $status->nama_status,
                ]),
        };

        return Response::structured([
            'kategori' => $category,
            'total' => $items->count(),
            'data' => $items->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'kategori' => $schema->string()
                ->enum(['klasifikasi', 'sifat_akses', 'status_berkas', 'status_alih_media'])
                ->required()
                ->description('Jenis data referensi yang diminta.'),
        ];
    }
}
