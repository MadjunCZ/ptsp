<?php

namespace App\Filament\Widgets;

use App\Models\Layanan;
use App\Models\Permohonan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PtspStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $base = Permohonan::visibleForUser();
        $layananQuery = Layanan::where('is_active', true);
        $user = auth()->user();
        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $base->whereHas('layanan', fn ($q) => $q->where('kategori_seksi', $user->seksi));
            $layananQuery->where('kategori_seksi', $user->seksi);
        }

        $total     = (clone $base)->count();
        $menunggu  = (clone $base)->where('status', Permohonan::STATUS_MENUNGGU)->count();
        $proses    = (clone $base)->where('status', Permohonan::STATUS_PROSES)->count();
        $selesai   = (clone $base)->where('status', Permohonan::STATUS_SELESAI)->count();
        $perbaikan = (clone $base)->where('status', Permohonan::STATUS_PERBAIKAN)->count();

        return [
            Stat::make('Total Permohonan', $total)
                ->description($layananQuery->count() . ' jenis layanan aktif')
                ->color('primary'),
            Stat::make('Menunggu PTSP', $menunggu)
                ->description($perbaikan . ' perlu perbaikan')
                ->color('warning'),
            Stat::make('Dalam Proses Seksi', $proses)
                ->description('Sedang ditelaah seksi')
                ->color('info'),
            Stat::make('Sudah Ditindaklanjuti', $selesai)
                ->description($total > 0 ? round(($selesai / $total) * 100) . '% selesai' : '0% selesai')
                ->color('success'),
        ];
    }
}