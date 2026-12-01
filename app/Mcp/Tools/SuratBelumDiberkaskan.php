<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Incoming;
use App\Models\Outcoming;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('surat_belum_diberkaskan')]
#[Description(
    'Menampilkan surat non-SRIKANDI yang belum masuk berkas arsip pada tahun tertentu. '
    .'Gunakan jenis masuk, keluar, atau semua, serta offset dan limit untuk halaman berikutnya.'
)]
class SuratBelumDiberkaskan extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'jenis' => ['nullable', 'in:masuk,keluar,semua'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $year = $this->identifyYear($request);

        if ($year instanceof Response) {
            return $year;
        }

        $type = (string) ($data['jenis'] ?? 'semua');
        $limit = $this->limitFrom($data);
        $offset = $this->offsetFrom($data);
        $fetchLimit = $offset + $limit;
        $total = 0;
        $rows = collect();

        if (in_array($type, ['masuk', 'semua'], true)) {
            $query = Incoming::query()
                ->with('filelist:id,nama_berkas')
                ->where('tahun', $year)
                ->pendingFiling()
                ->orderByDesc('tanggal_diterima')
                ->orderByDesc('nomor_agenda');

            $total += (clone $query)->count();
            $rows = $rows->merge(
                $query->limit($fetchLimit)->get()
                    ->map(fn ($letter): array => $this->letterRow($letter, 'masuk'))
            );
        }

        if (in_array($type, ['keluar', 'semua'], true)) {
            $query = Outcoming::query()
                ->with('filelist:id,nama_berkas')
                ->where('tahun', $year)
                ->pendingFiling()
                ->orderByDesc('tanggal_surat')
                ->orderByDesc('nomor_surat');

            $total += (clone $query)->count();
            $rows = $rows->merge(
                $query->limit($fetchLimit)->get()
                    ->map(fn ($letter): array => $this->letterRow($letter, 'keluar'))
            );
        }

        $results = $rows->slice($offset, $limit)->values();

        return Response::structured([
            'tahun' => $year,
            'jenis' => $type,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'terpotong' => $offset + $results->count() < $total,
            'hasil' => $results->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'jenis' => $schema->string()
                ->enum(['masuk', 'keluar', 'semua'])
                ->default('semua')
                ->description('Jenis surat yang belum diberkaskan.'),
            'tahun' => $schema->integer()
                ->min((int) config('app.start_year', 2025))
                ->max((int) now()->year)
                ->description('Tahun surat. Default tahun berjalan.'),
            'limit' => $schema->integer()
                ->min(1)
                ->max(50)
                ->default(20)
                ->description('Jumlah maksimal hasil gabungan.'),
            'offset' => $schema->integer()
                ->min(0)
                ->default(0)
                ->description('Jumlah hasil yang dilewati untuk halaman berikutnya.'),
        ];
    }
}
