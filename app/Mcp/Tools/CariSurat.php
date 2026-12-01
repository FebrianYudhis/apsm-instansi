<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Digital;
use App\Models\Incoming;
use App\Models\Outcoming;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('cari_surat')]
#[Description(
    'Mencari surat masuk, surat keluar, atau surat digital berdasarkan kata kunci, nomor surat, '
    .'pihak, dan rentang tanggal. Surat digital tidak memiliki tahun atau berkas. '
    .'Gunakan offset dan limit (maksimal 50) untuk halaman berikutnya.'
)]
class CariSurat extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $this->validated($request, [
            'jenis' => ['required', 'in:masuk,keluar,digital'],
            'kata_kunci' => ['nullable', 'string', 'max:100'],
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'pihak' => ['nullable', 'string', 'max:100'],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data instanceof Response) {
            return $data;
        }

        $type = (string) $data['jenis'];
        $limit = $this->limitFrom($data);
        $offset = $this->offsetFrom($data);
        $keyword = trim((string) ($data['kata_kunci'] ?? ''));
        $nomorSurat = trim((string) ($data['nomor_surat'] ?? ''));
        $pihak = trim((string) ($data['pihak'] ?? ''));
        $dateFrom = $data['tanggal_dari'] ?? null;
        $dateTo = $data['tanggal_sampai'] ?? null;
        $year = null;

        if ($type === 'digital') {
            $query = Digital::query();
            $this->applyKeyword($query, $keyword, ['perihal']);
            $query->orderByDesc('id');
        } else {
            $year = $this->identifyYear($request);

            if ($year instanceof Response) {
                return $year;
            }

            $query = $type === 'masuk'
                ? Incoming::query()->with('filelist:id,nama_berkas')->where('tahun', $year)
                : Outcoming::query()->with('filelist:id,nama_berkas')->where('tahun', $year);

            $dateColumn = $type === 'masuk' ? 'tanggal_diterima' : 'tanggal_surat';
            $this->applyDateRange($query, $dateColumn, $dateFrom, $dateTo);

            $this->applyKeyword(
                $query,
                $keyword,
                $type === 'masuk'
                    ? ['nomor_surat', 'perihal', 'pengirim']
                    : ['nomor_surat', 'perihal', 'tujuan']
            );

            if ($nomorSurat !== '') {
                $query->where('nomor_surat', 'like', "%{$nomorSurat}%");
            }

            if ($pihak !== '') {
                $query->where($type === 'masuk' ? 'pengirim' : 'tujuan', 'like', "%{$pihak}%");
            }

            $query->orderByDesc($dateColumn);
        }

        $total = (clone $query)->count();
        $letters = $query->offset($offset)->limit($limit)->get();

        return Response::structured([
            'jenis' => $type,
            'tahun' => $year,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'terpotong' => $offset + $letters->count() < $total,
            'hasil' => $letters
                ->map(fn ($letter): array => $this->letterRow($letter, $type))
                ->all(),
        ]);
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
                ->description('Jenis surat yang dicari.'),
            'tahun' => $schema->integer()
                ->min((int) config('app.start_year', 2025))
                ->max((int) now()->year)
                ->description('Tahun surat untuk jenis masuk/keluar. Default tahun berjalan.'),
            'kata_kunci' => $schema->string()
                ->max(100)
                ->description('Cari pada nomor surat, perihal, dan pengirim/tujuan.'),
            'nomor_surat' => $schema->string()
                ->max(100)
                ->description('Filter nomor surat secara parsial.'),
            'pihak' => $schema->string()
                ->max(100)
                ->description('Filter pengirim untuk surat masuk atau tujuan untuk surat keluar.'),
            'tanggal_dari' => $schema->string()
                ->format('date')
                ->description('Batas awal tanggal surat/diterima, format YYYY-MM-DD.'),
            'tanggal_sampai' => $schema->string()
                ->format('date')
                ->description('Batas akhir tanggal surat/diterima, format YYYY-MM-DD.'),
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

    /**
     * @param  array<int, string>  $columns
     */
    private function applyKeyword(Builder $query, string $keyword, array $columns): void
    {
        if ($keyword === '') {
            return;
        }

        $query->where(function (Builder $query) use ($keyword, $columns): void {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', "%{$keyword}%");
            }
        });
    }

    private function applyDateRange(Builder $query, string $column, mixed $from, mixed $to): void
    {
        if ($from !== null && $from !== '') {
            $query->whereDate($column, '>=', (string) $from);
        }

        if ($to !== null && $to !== '') {
            $query->whereDate($column, '<=', (string) $to);
        }
    }
}
