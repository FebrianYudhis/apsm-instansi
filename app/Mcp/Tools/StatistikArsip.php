<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithArsip;
use App\Models\Digital;
use App\Models\Filelist;
use App\Models\Incoming;
use App\Models\Outcoming;
use App\Models\Status;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('statistik_arsip')]
#[Description(
    'Menampilkan ringkasan angka arsip untuk satu tahun: surat masuk/keluar, surat digital, '
    .'berkas per status dan retensi, status alih media, surat belum diberkaskan, dan berkas tanpa isi.'
)]
class StatistikArsip extends Tool
{
    use InteractsWithArsip;

    public function handle(Request $request): Response|ResponseFactory
    {
        $year = $this->identifyYear($request);

        if ($year instanceof Response) {
            return $year;
        }

        $activeStatusId = Status::where('nama_status', Status::ACTIVE)->value('id');
        $inactiveStatusId = Status::where('nama_status', Status::INACTIVE)->value('id');
        $activeAndInactiveStatusIds = array_filter([$activeStatusId, $inactiveStatusId]);

        $incomings = Incoming::where('tahun', $year);
        $outcomings = Outcoming::where('tahun', $year);

        return Response::structured([
            'tahun' => $year,
            'surat' => [
                'masuk' => (clone $incomings)->count(),
                'keluar' => (clone $outcomings)->count(),
                'digital' => Digital::count(),
            ],
            'berkas' => [
                'aktif' => $activeStatusId ? Filelist::where('status_id', $activeStatusId)->count() : 0,
                'inaktif' => $inactiveStatusId ? Filelist::where('status_id', $inactiveStatusId)->count() : 0,
                'permanen' => Filelist::where('keterangan_akhir', 'Permanen')->count(),
                'musnah' => Filelist::where('keterangan_akhir', 'Musnah')->count(),
            ],
            'alih_media' => [
                'menunggu' => Filelist::where('keterangan_akhir', 'Permanen')
                    ->whereNull('alih_media_status_id')
                    ->when($activeAndInactiveStatusIds, function ($query) use ($activeAndInactiveStatusIds) {
                        $query->whereIn('status_id', $activeAndInactiveStatusIds);
                    })
                    ->count(),
                'diproses' => Filelist::where('keterangan_akhir', 'Permanen')
                    ->where('alih_media_status_id', Filelist::ALIH_MEDIA_PROCESSING)
                    ->count(),
                'gagal' => Filelist::where('keterangan_akhir', 'Permanen')
                    ->where('alih_media_status_id', Filelist::ALIH_MEDIA_FAILED)
                    ->count(),
                'selesai' => Filelist::where('keterangan_akhir', 'Permanen')
                    ->where('alih_media_status_id', Filelist::ALIH_MEDIA_CLOSED)
                    ->count(),
            ],
            'pekerjaan' => [
                'surat_belum_diberkaskan' => (clone $incomings)->pendingFiling()->count()
                    + (clone $outcomings)->pendingFiling()->count(),
                'berkas_tanpa_isi' => Filelist::withoutContents()->count(),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'tahun' => $schema->integer()
                ->min((int) config('app.start_year', 2025))
                ->max((int) now()->year)
                ->description('Tahun surat. Default tahun berjalan.'),
        ];
    }
}
