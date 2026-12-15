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
    protected static ?string $title = 'Laporan & Statistik';
    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.laporan-statistik';

    public string $timePreset = 'ALL';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public string $startDate = '';
    public string $endDate = '';
    public string $distTab = 'seksi';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('laporan.view'));
    }

    public function canExport(): bool
    {
        $user = auth()->user();
        return (bool) ($user && ($user->isSuperAdmin() || $user->can('laporan.export')));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly());
    }

    public function resetFilters(): void
    {
        $this->timePreset   = 'ALL';
        $this->seksiFilter  = 'ALL';
        $this->statusFilter = 'ALL';
        $this->startDate    = '';
        $this->endDate      = '';
    }

    protected function getFilteredQuery(): Builder
    {
        $query = Permohonan::query()->with('layanan');
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $user->seksi));
            $query->where('status', '!=', 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)');
        } elseif ($this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->timePreset === 'TODAY') {
            $query->whereDate('created_at', today());
        } elseif ($this->timePreset === '7D') {
            $query->where('created_at', '>=', now()->subDays(7)->startOfDay());
        } elseif ($this->timePreset === '14D') {
            $query->where('created_at', '>=', now()->subDays(14)->startOfDay());
        } elseif ($this->timePreset === '30D') {
            $query->where('created_at', '>=', now()->subDays(30)->startOfDay());
        } elseif ($this->timePreset === 'CUSTOM') {
            if ($this->startDate !== '') {
                $query->whereDate('created_at', '>=', $this->startDate);
            }
            if ($this->endDate !== '') {
                $query->whereDate('created_at', '<=', $this->endDate);
            }
        }

        return $query;
    }

    public function getReportDataProperty(): array
    {
        $apps      = $this->getFilteredQuery()->orderBy('created_at')->get();
        $total     = $apps->count();
        $menunggu  = $apps->where('status', Permohonan::STATUS_MENUNGGU)->count();
        $diterima  = $apps->where('status', Permohonan::STATUS_DITERIMA)->count();
        $proses    = $apps->where('status', Permohonan::STATUS_PROSES)->count();
        $selesai   = $apps->where('status', Permohonan::STATUS_SELESAI)->count();
        $perbaikan = $apps->where('status', Permohonan::STATUS_PERBAIKAN)->count();
        $aktif     = $total - $selesai - $perbaikan;

        $statusBreakdown = [
            ['key' => Permohonan::STATUS_MENUNGGU,  'label' => 'Menunggu PTSP',  'color' => '#f59e0b', 'count' => $menunggu],
            ['key' => Permohonan::STATUS_DITERIMA,  'label' => 'Diterima PTSP',  'color' => '#0ea5e9', 'count' => $diterima],
            ['key' => Permohonan::STATUS_PROSES,    'label' => 'Dalam Proses',   'color' => '#6366f1', 'count' => $proses],
            ['key' => Permohonan::STATUS_SELESAI,   'label' => 'Ditindaklanjuti','color' => '#10b981', 'count' => $selesai],
            ['key' => Permohonan::STATUS_PERBAIKAN, 'label' => 'Perbaikan',      'color' => '#f43f5e', 'count' => $perbaikan],
        ];

        $byDate = $apps
            ->groupBy(fn ($a) => $a->created_at->format('Y-m-d'))
            ->map->count()
            ->sortKeys()
            ->toArray();

        $bySeksi = [];
        foreach (array_keys(Layanan::KATEGORI_OPTIONS) as $kode) {
            $subset    = $apps->filter(fn ($a) => ($a->layanan->kategori_seksi ?? '') === $kode);
            $bySeksi[] = [
                'kode'    => $kode,
                'label'   => str_replace('_', ' ', $kode),
                'total'   => $subset->count(),
                'selesai' => $subset->where('status', Permohonan::STATUS_SELESAI)->count(),
            ];
        }
        usort($bySeksi, fn ($a, $b) => $b['total'] <=> $a['total']);

        $byLayanan = $apps->groupBy(fn ($a) => $a->layanan->nama ?? 'Lainnya')
            ->map(function ($items, $nama) {
                $kode      = $items->first()->layanan->kategori_seksi ?? 'SEKJEN';
                $selesai   = $items->where('status', Permohonan::STATUS_SELESAI)->count();
                $perbaikan = $items->where('status', Permohonan::STATUS_PERBAIKAN)->count();
                $totalRow  = $items->count();

                return [
                    'nama'      => $nama,
                    'kode'      => $kode,
                    'seksi'     => str_replace('_', ' ', $kode),
                    'total'     => $totalRow,
                    'selesai'   => $selesai,
                    'proses'    => $totalRow - $selesai - $perbaikan,
                    'perbaikan' => $perbaikan,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->toArray();

        return compact(
            'total',
            'selesai',
            'aktif',
            'perbaikan',
            'statusBreakdown',
            'byDate',
            'bySeksi',
            'byLayanan'
        );
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless($this->canExport(), 403);

        $rows     = $this->getFilteredQuery()->latest()->get();
        $filename = 'Laporan_PTSP_Nganjuk_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Tiket', 'Tanggal', 'Pemohon', 'No WA', 'Seksi', 'Jenis Layanan', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->no_tiket,
                    $r->created_at->format('d M Y, H:i') . ' WIB',
                    $r->nama_lengkap,
                    $r->no_wa,
                    $r->seksi_label,
                    $r->layanan->nama ?? '-',
                    $r->display_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}