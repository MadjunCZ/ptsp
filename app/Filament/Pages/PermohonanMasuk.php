<?php

namespace App\Filament\Pages;

use App\Enums\PermohonanStatus;
use App\Models\Permohonan;
use App\Services\GoWhatsappService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PermohonanMasuk extends Page
{
    use WithFileUploads;
    use WithPagination;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Permohonan Masuk';
    protected static ?string $title = 'Permohonan Masuk';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.permohonan-masuk';

    public string $search = '';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public int $perPage = 5;

    // State Modal Detail Permohonan
    public bool $showDetailModal = false;
    public ?int $selectedId = null;
    public int $editStatus = 1;
    public string $editCatatan = '';

    /** @var array<int, array<string, mixed>> */
    public array $detailDocs = [];

    /** @var mixed */
    public $dokumenHasilFile = null;

    public ?string $existingHasilPath = null;
    public ?string $existingHasilName = null;

    public function mount(): void
    {
        $detailId = request()->integer('detail');
        if ($detailId > 0) {
            $this->openDetailModal($detailId);
        }
        if ($this->isOperatorSeksiOnly()) {
            $seksi = (string) (auth()->user()?->seksi ?? 'ALL');
            if ($seksi !== '') {
                $this->seksiFilter = $seksi;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSeksiFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function filterByStatus(string $status): void
    {
        $this->statusFilter = ($this->statusFilter === $status) ? 'ALL' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'ALL';
        if (! $this->isOperatorSeksiOnly()) {
            $this->seksiFilter = 'ALL';
        }
        $this->resetPage();
    }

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

    public static function getScopedQuery(): Builder
    {
        $query = method_exists(Permohonan::class, 'scopeVisibleForUser')
            ? Permohonan::visibleForUser()
            : Permohonan::query();

        return $query->with('layanan');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (
            $user
            && method_exists($user, 'hasRole')
            && $user->hasRole('Operator Seksi')
            && ! $user->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan'])
        ) {
            $count = static::getScopedQuery()
                ->whereIn('status', [Permohonan::STATUS_DITERIMA_PTSP, Permohonan::STATUS_DALAM_PROSES_SEKSI])
                ->count();

            return $count > 0 ? (string) $count : null;
        }

        $count = static::getScopedQuery()
            ->where('status', Permohonan::STATUS_MENUNGGU_PTSP)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * Metadata label & warna badge 7 kategori seksi sesuai template.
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

    public function statusBadgeStyle(int|string|null $status): string
    {
        return Permohonan::statusBadgeStyle($status);
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function statusCounts(): array
    {
        $base = static::getScopedQuery();

        return [
            1 => (clone $base)->where('status', 1)->count(),
            2 => (clone $base)->where('status', 2)->count(),
            3 => (clone $base)->where('status', 3)->count(),
            4 => (clone $base)->where('status', 4)->count(),
            5 => (clone $base)->where('status', 5)->count(),
        ];
    }

    #[Computed]
    public function permohonans(): LengthAwarePaginator
    {
        $query = static::getScopedQuery();

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('no_tiket', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('no_wa', 'like', "%{$q}%")
                    ->orWhere('asal_instansi', 'like', "%{$q}%")
                    ->orWhereHas('layanan', fn (Builder $lq) => $lq->where('nama', 'like', "%{$q}%"));
            });
        }

        if (! $this->isOperatorSeksiOnly() && $this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $lq) => $lq->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $statusInt = PermohonanStatus::normalizeToInt($this->statusFilter);
            $query->where('status', $statusInt);
        }

        return $query->latest()->paginate($this->perPage);
    }

    #[Computed]
    public function selectedPermohonan(): ?Permohonan
    {
        if (! $this->selectedId) {
            return null;
        }

        return static::getScopedQuery()->where('id', $this->selectedId)->first();
    }

    /**
     * Pembaruan status cepat dari dropdown tabel.
     * Jika status diubah menjadi 4 (Selesai) atau 5 (Perbaikan), otomatis buka
     * Modal Detail agar petugas mengunggah dokumen hasil / memilih berkas revisi.
     */
    public function updateStatusInline(int $id, int|string $newStatus): void
    {
        $permohonan = static::getScopedQuery()->where('id', $id)->first();
        if (! $permohonan) {
            return;
        }

        $targetStatus = PermohonanStatus::normalizeToInt($newStatus);

        if ($this->isOperatorSeksiOnly() && $targetStatus === Permohonan::STATUS_MENUNGGU_PTSP) {
            return;
        }

        if (in_array($targetStatus, [Permohonan::STATUS_SUDAH_DITINDAKLANJUTI, Permohonan::STATUS_PERBAIKAN], true)) {
            $this->openDetailModal($id, $targetStatus);

            Notification::make()
                ->title($targetStatus === Permohonan::STATUS_SUDAH_DITINDAKLANJUTI
                    ? 'Unggah dokumen tindak lanjut terlebih dahulu untuk menyelesaikan layanan.'
                    : 'Tandai berkas yang perlu diperbaiki & isi catatan perbaikan.')
                ->warning()
                ->send();

            return;
        }

        $riwayat = is_array($permohonan->riwayat_status) ? $permohonan->riwayat_status : [];
        $seksiLabel = $this->getSeksiBadgeMeta($permohonan->layanan?->kategori_seksi)['label'];
        $statusText = Permohonan::statusLabel($targetStatus, $seksiLabel);

        $riwayat[] = [
            'status'     => $statusText,
            'waktu'      => now()->translatedFormat('d M Y, H:i') . ' WIB',
            'keterangan' => 'Status diperbarui oleh ' . (auth()->user()?->name ?? 'Petugas PTSP') . '.',
        ];

        $permohonan->update([
            'status'         => $targetStatus,
            'riwayat_status' => $riwayat,
        ]);

        unset($this->permohonans, $this->statusCounts);

        Notification::make()
            ->title("Status {$permohonan->no_tiket} diperbarui menjadi {$statusText}.")
            ->success()
            ->send();
    }

    public function openDetailModal(int $id, ?int $presetStatus = null): void
    {
        $permohonan = static::getScopedQuery()->where('id', $id)->first();
        if (! $permohonan) {
            return;
        }

        $this->selectedId        = $permohonan->id;
        $this->editStatus        = $presetStatus ?? (int) ($permohonan->status ?? 1);
        $this->editCatatan       = (string) ($permohonan->catatan_petugas ?? '');
        $this->dokumenHasilFile  = null;
        $this->existingHasilPath = $permohonan->dokumen_hasil_path;
        $this->existingHasilName = $permohonan->dokumen_hasil_name;

        $rawDocs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $this->detailDocs = array_values(array_map(static function (array $doc): array {
            return [
                'label'              => $doc['label'] ?? 'Dokumen Persyaratan',
                'file_name'          => $doc['file_name'] ?? basename((string) ($doc['path'] ?? 'berkas.pdf')),
                'path'               => $doc['path'] ?? '',
                'status'             => $doc['status'] ?? 'valid',
                'note'               => $doc['note'] ?? '',
                'previous_file_name' => $doc['previous_file_name'] ?? null,
            ];
        }, $rawDocs));

        $this->resetValidation();
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal  = false;
        $this->selectedId       = null;
        $this->dokumenHasilFile = null;
        $this->detailDocs       = [];
        $this->resetValidation();
    }

    public function setDocStatus(int $index, string $status): void
    {
        if (! isset($this->detailDocs[$index])) {
            return;
        }

        $this->detailDocs[$index]['status'] = $status;
        if ($status !== 'revision') {
            $this->detailDocs[$index]['note'] = '';
        } else {
            $this->editStatus = Permohonan::STATUS_PERBAIKAN;
        }
    }

    public function appendQuickNote(string $snippet): void
    {
        $current = trim($this->editCatatan);
        $this->editCatatan = $current !== '' ? "{$current} {$snippet}" : $snippet;
    }

    public function getPerbaikanUrlForSelected(): string
    {
        $permohonan = $this->selectedPermohonan;
        if (! $permohonan) {
            return '';
        }

        return app(GoWhatsappService::class)->buildPerbaikanUrl($permohonan->no_tiket);
    }

    public function getWaPerbaikanMessageForSelected(): string
    {
        $permohonan = $this->selectedPermohonan;
        if (! $permohonan) {
            return '';
        }

        $note = trim($this->editCatatan) !== ''
            ? trim($this->editCatatan)
            : 'Mohon melengkapi berkas persyaratan.';

        $flagged = array_filter($this->detailDocs, static fn (array $d): bool => ($d['status'] ?? '') === 'revision');
        $filesText = '';
        if (! empty($flagged)) {
            $lines = array_map(
                static fn (array $d): string => '- ' . ($d['label'] ?? 'Berkas') . (! empty($d['note']) ? ' (' . $d['note'] . ')' : ''),
                $flagged
            );
            $filesText = "\nBerkas perlu diunggah ulang:\n" . implode("\n", $lines);
        }

        return "Yth. {$permohonan->nama_lengkap},\n"
            . "Permohonan PTSP Kemenag Kab. Nganjuk Anda dengan No. Tiket *{$permohonan->no_tiket}* (" . ($permohonan->layanan?->nama ?? '-') . ") berstatus *PERBAIKAN*.\n\n"
            . "Catatan Petugas: {$note}{$filesText}\n\n"
            . "Silakan unggah ulang berkas melalui tautan berikut:\n"
            . $this->getPerbaikanUrlForSelected();
    }

    public function getWaDirectUrlForSelected(): string
    {
        $permohonan = $this->selectedPermohonan;
        if (! $permohonan) {
            return '#';
        }

        $digits = preg_replace('/\D+/', '', (string) $permohonan->no_wa) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($this->getWaPerbaikanMessageForSelected());
    }

    public function saveDetail(): void
    {
        $permohonan = $this->selectedPermohonan;
        if (! $permohonan) {
            return;
        }

        $targetStatus = (int) $this->editStatus;
        $catatan      = trim($this->editCatatan);

        if ($targetStatus === Permohonan::STATUS_SUDAH_DITINDAKLANJUTI && ! $this->dokumenHasilFile && empty($this->existingHasilPath)) {
            $this->addError('dokumenHasilFile', 'Wajib mengunggah Dokumen Tindak Lanjut sebelum mengubah status ke Sudah Ditindaklanjuti.');
            return;
        }

        if ($targetStatus === Permohonan::STATUS_PERBAIKAN && $catatan === '') {
            $this->addError('editCatatan', 'Wajib mengisi Catatan Alasan Perbaikan agar pemohon mengetahui kekurangannya.');
            return;
        }

        if ($this->dokumenHasilFile) {
            $this->validate([
                'dokumenHasilFile' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ], [
                'dokumenHasilFile.mimes' => 'Dokumen tindak lanjut harus berformat PDF, JPG, atau PNG.',
                'dokumenHasilFile.max'   => 'Ukuran maksimal dokumen tindak lanjut adalah 5 MB.',
            ]);
        }

        $hasilPath = $this->existingHasilPath;
        $hasilName = $this->existingHasilName;

        if ($this->dokumenHasilFile) {
            $folder    = 'hasil-ptsp/' . date('Y/m') . '/' . $permohonan->no_tiket;
            $hasilPath = $this->dokumenHasilFile->store($folder, 'public');
            $hasilName = $this->dokumenHasilFile->getClientOriginalName();
        }

        $seksiLabel = $this->getSeksiBadgeMeta($permohonan->layanan?->kategori_seksi)['label'];
        $statusText = Permohonan::statusLabel($targetStatus, $seksiLabel);

        $riwayat = is_array($permohonan->riwayat_status) ? $permohonan->riwayat_status : [];
        $riwayat[] = [
            'status'     => $statusText,
            'waktu'      => now()->translatedFormat('d M Y, H:i') . ' WIB',
            'keterangan' => $catatan !== ''
                ? $catatan
                : ($targetStatus === Permohonan::STATUS_SUDAH_DITINDAKLANJUTI
                    ? 'Dokumen tindak lanjut telah diterbitkan oleh ' . (auth()->user()?->name ?? 'Petugas') . '.'
                    : 'Status diperbarui oleh ' . (auth()->user()?->name ?? 'Petugas') . '.'),
        ];

        $permohonan->update([
            'status'             => $targetStatus,
            'catatan_petugas'    => $catatan !== '' ? $catatan : null,
            'dokumen_paths'      => $this->detailDocs,
            'dokumen_hasil_path' => $hasilPath,
            'dokumen_hasil_name' => $hasilName,
            'riwayat_status'     => $riwayat,
        ]);

        $ticket = $permohonan->no_tiket;
        $this->closeDetailModal();
        unset($this->permohonans, $this->statusCounts);

        Notification::make()
            ->title("Perubahan tiket {$ticket} berhasil disimpan.")
            ->success()
            ->send();
    }
}
