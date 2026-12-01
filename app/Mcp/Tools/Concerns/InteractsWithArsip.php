<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Filelist;
use App\Services\ActiveYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

trait InteractsWithArsip
{
    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>|Response
     */
    protected function validated(Request $request, array $rules): array|Response
    {
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return Response::error((string) $validator->errors()->first());
        }

        return $validator->validated();
    }

    protected function identifyYear(Request $request): int|Response
    {
        $year = $request->get('tahun');

        if ($year === null || $year === '') {
            return (int) now()->year;
        }

        if (! is_numeric($year)) {
            return Response::error('Tahun harus berupa angka.');
        }

        $year = (int) $year;
        $activeYear = app(ActiveYear::class);

        if (! $activeYear->isSelectable($year)) {
            $startYear = (int) config('app.start_year', 2025);
            $currentYear = (int) now()->year;

            return Response::error("Tahun {$year} tidak valid. Gunakan tahun antara {$startYear} dan {$currentYear}.");
        }

        return $year;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function limitFrom(array $data, int $default = 20, int $max = 50): int
    {
        return min(max((int) ($data['limit'] ?? $default), 1), $max);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function offsetFrom(array $data): int
    {
        return max((int) ($data['offset'] ?? 0), 0);
    }

    protected function letterDetailUrl(string $type, int $id): string
    {
        return route('surat.detailItem', ['jenis' => $type, 'idSurat' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function letterRow(Model $letter, string $type): array
    {
        $base = [
            'jenis' => $type,
            'id' => $letter->getKey(),
            'nomor_agenda' => null,
            'nomor_surat' => null,
            'tanggal' => null,
            'pihak' => null,
            'perihal' => null,
            'tahun' => null,
            'is_srikandi' => null,
            'is_digital' => null,
            'berkas' => null,
            'detail_url' => $this->letterDetailUrl($type, (int) $letter->getKey()),
        ];

        return match ($type) {
            'masuk' => [
                ...$base,
                'nomor_agenda' => $letter->nomor_agenda,
                'nomor_surat' => $letter->nomor_surat,
                'tanggal' => $this->dateValue($letter->tanggal_diterima),
                'pihak' => $letter->pengirim,
                'perihal' => $letter->perihal,
                'tahun' => $letter->tahun,
                'is_srikandi' => (bool) $letter->is_srikandi,
                'is_digital' => false,
                'berkas' => $this->letterFilelist($letter),
            ],
            'keluar' => [
                ...$base,
                'nomor_surat' => $letter->nomor_surat,
                'tanggal' => $this->dateValue($letter->tanggal_surat),
                'pihak' => $letter->tujuan,
                'perihal' => $letter->perihal,
                'tahun' => $letter->tahun,
                'is_srikandi' => (bool) $letter->is_srikandi,
                'is_digital' => (bool) $letter->is_digital,
                'berkas' => $this->letterFilelist($letter),
            ],
            default => [
                ...$base,
                'perihal' => $letter->perihal,
                'is_digital' => true,
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function filelistRow(Filelist $filelist): array
    {
        return [
            'id' => $filelist->getKey(),
            'kode_klasifikasi' => $filelist->classification?->kode_klasifikasi,
            'keterangan_klasifikasi' => $filelist->classification?->keterangan,
            'nama_berkas' => $filelist->nama_berkas,
            'status' => $filelist->status?->nama_status,
            'retensi_aktif' => $filelist->retensi_aktif,
            'retensi_inaktif' => $filelist->retensi_inaktif,
            'keterangan_akhir' => $filelist->keterangan_akhir,
            'status_alih_media' => $filelist->alihMediaStatus?->nama_status,
            'jumlah_surat_masuk' => $filelist->incomings_count ?? null,
            'jumlah_surat_keluar' => $filelist->outcomings_count ?? null,
            'detail_url' => route('berkas.buka', ['id' => $filelist->getKey()]),
        ];
    }

    /**
     * @return array{id: int, nama: string}|null
     */
    private function letterFilelist(Model $letter): ?array
    {
        if ($letter->filelist === null) {
            return null;
        }

        return [
            'id' => $letter->filelist->getKey(),
            'nama' => $letter->filelist->nama_berkas,
        ];
    }

    private function dateValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (string) $value;
    }
}
