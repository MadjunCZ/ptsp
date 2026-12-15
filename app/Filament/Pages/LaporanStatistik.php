<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use App\Models\Permohonan;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class LaporanStatistik extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Laporan & Statistik';
    protected static ?string $title = 'Laporan & Statistik Layanan';
    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.laporan-statistik';

    public string $timePreset = 'ALL';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public string $distTab = 'seksi';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('laporan.view'));
    }

    protected function getFilteredQuery(): Builder
    {
        $query = Permohonan::query()->with('layanan');
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $user->seksi));
        } elseif ($this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->timePreset === 'TODAY') {
            $query->whereDate('created_at', today());
        } elseif ($this->timePreset === '7D') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($this->timePreset === '30D') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        return $query;
    }

    public function getReportDataProperty(): array
    {
        $apps = $this->getFilteredQuery()->orderBy('created_at')->get();
        $total = $apps->count();
        $selesai = $apps->where('status', Permohonan::STATUS_SELESAI)->count();
        $perbaikan = $apps->where('status', Permohonan::STATUS_PERBAIKAN)->count();
        $aktif = $total - $selesai - $perbaikan;

        $byDate = $apps->groupBy(fn ($a) => $a->created_at->format('Y-m-d'))->map->count()->toArray();

        $bySeksi = [];
        foreach (array_keys(Layanan::KATEGORI_OPTIONS) as $kode) {
            $subset = $apps->filter(fn ($a) => ($a->layanan->kategori_seksi ?? '') === $kode);
            $bySeksi[] = [
                'label'   => str_replace('_', ' ', $kode),
                'total'   => $subset->count(),
                'selesai' => $subset->where('status', Permohonan::STATUS_SELESAI)->count(),
            ];
        }
        usort($bySeksi, fn ($a, $b) => $b['total'] <=> $a['total']);

        $byLayanan = $apps->groupBy(fn ($a) => $a->layanan->nama ?? 'Lainnya')
            ->map(fn ($items, $nama) => [
                'nama'      => $nama,
                'seksi'     => str_replace('_', ' ', $items->first()->layanan->kategori_seksi ?? 'SEKJEN'),
                'total'     => $items->count(),
                'selesai'   => $items->where('status', Permohonan::STATUS_SELESAI)->count(),
                'perbaikan' => $items->where('status', Permohonan::STATUS_PERBAIKAN)->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->toArray();

        return compact('total', 'selesai', 'aktif', 'perbaikan', 'byDate', 'bySeksi', 'byLayanan');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->getFilteredQuery()->latest()->get();
        $filename = 'Laporan_PTSP_Nganjuk_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Tiket', 'Tanggal', 'Pemohon', 'No WA', 'Seksi', 'Jenis Layanan', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->no_tiket,
                    $r->created_at->format('d M Y H:i'),
                    $r->nama_lengkap,
                    $r->no_wa,
                    $r->seksi_label,
                    $r->layanan->nama ?? '-',
                    $r->display_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}