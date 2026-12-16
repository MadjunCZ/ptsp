<?php

namespace App\Filament\Pages;

use App\Enums\PermohonanStatus;
use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $title = 'Dashboard';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.dashboard';

    /**
     * Kosongkan widget bawaan Filament agar tampilan 100% mengikuti template.
     *
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [];
    }

    /**
     * @return array<class-string>
     */
    public function getHeaderWidgets(): array
    {
        return [];
    }

    /**
     * @return array<class-string>
     */
    public function getFooterWidgets(): array
    {
        return [];
    }

    /**
     * Memeriksa apakah pengguna yang login hanya memiliki role Operator Seksi.
     */
    public function isOperatorSeksiOnly(): bool
    {
        $user = auth()->user();

        return (bool) (
            $user
            && method_exists($user, 'hasRole')
            && $user->hasRole('Operator Seksi')
            && ! $user->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan'])
        );
    }

    /**
     * Query permohonan ter-scope sesuai role petugas aktif.
     */
    public function getScopedPermohonanQuery(): Builder
    {
        $query = method_exists(Permohonan::class, 'scopeVisibleForUser')
            ? Permohonan::visibleForUser()
            : Permohonan::query();

        return $query->with('layanan');
    }

    /**
     * Statistik KPI Utama (4 Kartu) & Ringkasan Sekunder (3 Kartu).
     *
     * @return array<string, int>
     */
    #[Computed]
    public function stats(): array
    {
        $base = $this->getScopedPermohonanQuery();

        $total     = (clone $base)->count();
        $menunggu  = (clone $base)->where('status', 1)->count();
        $diterima  = (clone $base)->where('status', 2)->count();
        $proses    = (clone $base)->where('status', 3)->count();
        $selesai   = (clone $base)->where('status', 4)->count();
        $perbaikan = (clone $base)->where('status', 5)->count();
        $rate      = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

        $layananAktif = Schema::hasTable('layanans')
            ? Layanan::where('is_active', true)->count()
            : 0;

        $usersCount = Schema::hasTable('users')
            ? User::count()
            : 0;

        return [
            'total'         => $total,
            'ptsp_total'    => $menunggu + $diterima,
            'menunggu'      => $menunggu,
            'diterima'      => $diterima,
            'proses'        => $proses,
            'selesai'       => $selesai,
            'perbaikan'     => $perbaikan,
            'rate'          => $rate,
            'layanan_aktif' => $layananAktif,
            'users_count'   => $usersCount,
        ];
    }

    /**
     * Distribusi permohonan:
     * - Untuk Operator Seksi: distribusi per Jenis Layanan pada seksinya.
     * - Untuk Super Admin / PTSP / Pimpinan: distribusi pada 7 Seksi.
     *
     * @return array<int, array{key: string, label: string, count: int, pct: int}>
     */
    #[Computed]
    public function seksiDistribution(): array
    {
        $base = $this->getScopedPermohonanQuery();
        $rows = [];

        if ($this->isOperatorSeksiOnly()) {
            $userSeksi = (string) (auth()->user()?->seksi ?? '');
            $layananQuery = Layanan::query()->orderBy('nama');
            if ($userSeksi !== '') {
                $layananQuery->where('kategori_seksi', $userSeksi);
            }

            foreach ($layananQuery->get() as $layanan) {
                $count = (clone $base)
                    ->where('layanan_id', $layanan->id)
                    ->count();

                $rows[] = [
                    'key'   => (string) $layanan->id,
                    'label' => $layanan->nama,
                    'count' => $count,
                    'pct'   => 0,
                ];
            }
        } else {
            $seksiList = [
                'SEKJEN'          => 'SEKJEN',
                'BIMAS_ISLAM'     => 'BIMAS ISLAM',
                'PENDMA'          => 'PENDMA',
                'PAIS'            => 'PAIS',
                'PD_PONTREN'      => 'PD PONTREN',
                'LAYANAN_KRISTEN' => 'LAYANAN KRISTEN',
                'LAYANAN_KATOLIK' => 'LAYANAN KATOLIK',
            ];

            foreach ($seksiList as $key => $label) {
                $count = (clone $base)
                    ->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $key))
                    ->count();

                $rows[] = [
                    'key'   => $key,
                    'label' => $label,
                    'count' => $count,
                    'pct'   => 0,
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $maxCount = max(1, ...array_column($rows, 'count'));
        foreach ($rows as &$row) {
            $row['pct'] = (int) round(($row['count'] / $maxCount) * 100);
        }
        unset($row);

        return $rows;
    }

    /**
     * 5 Permohonan terbaru untuk tabel ringkasan Dashboard.
     *
     * @return Collection<int, Permohonan>
     */
    #[Computed]
    public function recentPermohonans(): Collection
    {
        return $this->getScopedPermohonanQuery()
            ->latest()
            ->limit(5)
            ->get();
    }

    /**
     * Metadata warna & label lencana 7 Seksi sesuai template.
     *
     * @return array{label: string, style: string}
     */
    public function getSeksiBadgeMeta(?string $kategori): array
    {
        $key = strtoupper(trim((string) $kategori));

        return match ($key) {
            'BIMAS_ISLAM'     => ['label' => 'BIMAS ISLAM', 'style' => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;'],
            'PENDMA'          => ['label' => 'PENDMA', 'style' => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;'],
            'PAIS'            => ['label' => 'PAIS', 'style' => 'background:#fef3c7;color:#92400e;border-color:#fde68a;'],
            'PD_PONTREN'      => ['label' => 'PD PONTREN', 'style' => 'background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;'],
            'LAYANAN_KRISTEN' => ['label' => 'LAYANAN KRISTEN', 'style' => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;'],
            'LAYANAN_KATOLIK' => ['label' => 'LAYANAN KATOLIK', 'style' => 'background:#fce7f3;color:#9d174d;border-color:#fbcfe8;'],
            default           => ['label' => $key !== '' ? str_replace('_', ' ', $key) : 'SEKJEN', 'style' => 'background:#f1f5f9;color:#334155;border-color:#cbd5e1;'],
        };
    }

    /**
     * Warna pill status (1..5) sesuai template.
     */
    public function statusBadgeStyle(int|string|null $status): string
    {
        if (method_exists(Permohonan::class, 'statusBadgeStyle')) {
            return Permohonan::statusBadgeStyle($status);
        }

        $code = class_exists(PermohonanStatus::class)
            ? PermohonanStatus::normalizeToInt($status)
            : (int) $status;

        return match ($code) {
            2       => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
            3       => 'background:#e0e7ff;color:#3730a3;border-color:#c7d2fe;',
            4       => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
            5       => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
            default => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
        };
    }

    public function getLaporanUrl(): string
    {
        if (Route::has('filament.admin.pages.laporan-statistik')) {
            return route('filament.admin.pages.laporan-statistik');
        }

        return url('/admin/laporan-statistik');
    }

    public function getPermohonanUrl(?int $detailId = null): string
    {
        $baseUrl = Route::has('filament.admin.pages.permohonan-masuk')
            ? route('filament.admin.pages.permohonan-masuk')
            : url('/admin/permohonan-masuk');

        if ($detailId !== null) {
            return $baseUrl . '?detail=' . $detailId;
        }

        return $baseUrl;
    }
}
