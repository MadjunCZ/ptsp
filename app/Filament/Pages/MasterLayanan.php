<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

class MasterLayanan extends Page
{
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Master Layanan';
    protected static ?string $title = 'Master Layanan';
    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.master-layanan';

    // Filter, Pencarian & Pagination
    public string $search = '';
    public string $kategoriFilter = 'ALL';
    public string $activeFilter = 'ALL';
    public int $perPage = 8;

    // Seleksi Hapus Massal
    public array $selectedIds = [];
    public bool $selectAll = false;

    // Modal Detail Layanan
    public bool $showViewModal = false;
    public ?int $viewRecordId = null;

    // Modal Tambah / Edit Layanan (3 Section + Repeaters)
    public bool $showFormModal = false;
    public ?int $editId = null;
    public string $formKategori = 'SEKJEN';
    public string $formSla = '3 Hari Kerja';
    public string $formNama = '';
    public string $formBiaya = 'Tanpa Biaya / Gratis';
    public bool $formIsActive = true;
    public array $formSyarat = [];
    public array $formDokumen = [];
    public array $formAlur = [];
    public string $formError = '';

    // Modal Konfirmasi Hapus (Satuan & Massal)
    public bool $showDeleteModal = false;
    public string $deleteMode = 'single';
    public ?int $deleteTargetId = null;
    public string $deleteModalTitle = 'Konfirmasi Hapus';
    public string $deleteModalMessage = '';

    public const DEFAULT_SOP = [
        'Pemohon mengajukan permohonan & mengunggah dokumen persyaratan via PTSP Online.',
        'Tim PTSP memeriksa kelengkapan berkas dan meneruskan ke Seksi tujuan.',
        'Seksi terkait melakukan verifikasi teknis & penyusunan dokumen tindak lanjut.',
        'Pengesahan pimpinan dan penerbitan dokumen hasil layanan ke pemohon.',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && (
            $user->isSuperAdmin()
            || $user->can('layanan.view')
            || $user->can('layanan.manage')
        );
    }

    /**
     * Membatasi query Master Layanan sesuai seksi khusus untuk role Operator Seksi.
     */
    public static function getScopedQuery(): Builder
    {
        $query = Layanan::query();
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->where('kategori_seksi', $user->seksi);
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            return (string) static::getScopedQuery()->where('is_active', true)->count();
        } catch (Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'success';
    }

    public function canManage(): bool
    {
        $user = auth()->user();
        return (bool) ($user && ($user->isSuperAdmin() || $user->can('layanan.manage')));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedKategoriFilter(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedActiveFilter(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->getFilteredQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $totalFiltered = $this->getFilteredQuery()->count();
        $this->selectAll = $totalFiltered > 0 && count($this->selectedIds) >= $totalFiltered;
    }

    protected function getFilteredQuery()
    {
        $query = static::getScopedQuery()->orderBy('kategori_seksi')->orderBy('nama');

        if (! $this->isSeksiLocked() && $this->kategoriFilter !== 'ALL') {
            $query->where('kategori_seksi', $this->kategoriFilter);
        }

        if ($this->activeFilter === 'ACTIVE') {
            $query->where('is_active', true);
        } elseif ($this->activeFilter === 'INACTIVE') {
            $query->where('is_active', false);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('estimasi_sla', 'like', "%{$q}%")
                    ->orWhere('kategori_seksi', 'like', "%{$q}%");
            });
        }

        return $query;
    }

    public function getRecordsProperty()
    {
        return $this->getFilteredQuery()->paginate($this->perPage);
    }

    public function getViewRecordProperty(): ?Layanan
    {
        if (! $this->viewRecordId) {
            return null;
        }

        return static::getScopedQuery()->find($this->viewRecordId);
    }

    public function toggleActive(int $id): void
    {
        if (! $this->canManage()) {
            Notification::make()->title('Anda tidak memiliki izin mengubah Master Layanan.')->danger()->send();
            return;
        }

        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $svc->update(['is_active' => ! $svc->is_active]);

        Notification::make()
            ->title('Layanan "' . $svc->nama . '" ' . ($svc->is_active ? 'diaktifkan.' : 'dinonaktifkan.'))
            ->success()
            ->send();
    }

    public function openViewModal(int $id): void
    {
        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $this->viewRecordId  = $svc->id;
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewRecordId  = null;
    }

    public function editFromViewModal(): void
    {
        $id = $this->viewRecordId;
        $this->closeViewModal();
        if ($id) {
            $this->openFormModal($id);
        }
    }

    public function openFormModal(?int $id = null): void
    {
        if (! $this->canManage()) {
            Notification::make()->title('Anda tidak memiliki izin mengelola Master Layanan.')->danger()->send();
            return;
        }

        $this->formError = '';

        if ($id) {
            $svc = static::getScopedQuery()->find($id);
            if (! $svc) {
                return;
            }

            $this->editId       = $svc->id;
            $this->formKategori = $this->isSeksiLocked() ? (string) auth()->user()->seksi : $svc->kategori_seksi;
            $this->formSla      = $svc->estimasi_sla ?: '3 Hari Kerja';
            $this->formNama     = $svc->nama;
            $this->formBiaya    = $svc->biaya ?: 'Tanpa Biaya / Gratis';
            $this->formIsActive = (bool) $svc->is_active;

            $rawSyarat = is_array($svc->syarat) ? $svc->syarat : [];
            $this->formSyarat = array_values(array_map(
                fn ($x) => ['uraian' => is_string($x) ? $x : (string) ($x['uraian'] ?? '')],
                $rawSyarat
            ));
            if (empty($this->formSyarat)) {
                $this->formSyarat = [['uraian' => 'Scan KTP Pemohon']];
            }

            $rawDok = is_array($svc->dokumen_wajib) ? $svc->dokumen_wajib : [];
            $this->formDokumen = array_values(array_map(
                fn ($d) => [
                    'nama_dokumen' => is_string($d) ? $d : (string) ($d['nama_dokumen'] ?? $d['nama'] ?? ''),
                    'format'       => is_string($d) ? 'PDF/JPG/PNG' : (string) ($d['format'] ?? 'PDF/JPG/PNG'),
                ],
                $rawDok
            ));
            if (empty($this->formDokumen)) {
                $this->formDokumen = [['nama_dokumen' => 'Surat Permohonan', 'format' => 'PDF']];
            }

            $rawAlur = is_array($svc->alur_pelayanan) ? $svc->alur_pelayanan : [];
            $this->formAlur = array_values(array_map(
                fn ($a) => ['tahap' => is_string($a) ? $a : (string) ($a['tahap'] ?? '')],
                $rawAlur
            ));
            if (empty($this->formAlur)) {
                $this->formAlur = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
            }
        } else {
            $this->editId       = null;
            $this->formKategori = $this->isSeksiLocked() ? (string) auth()->user()->seksi : 'SEKJEN';
            $this->formSla      = '3 Hari Kerja';
            $this->formNama     = '';
            $this->formBiaya    = 'Tanpa Biaya / Gratis';
            $this->formIsActive = true;
            $this->formSyarat   = [['uraian' => 'Scan KTP Pemohon']];
            $this->formDokumen  = [['nama_dokumen' => 'Surat Permohonan', 'format' => 'PDF']];
            $this->formAlur     = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
        }

        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editId        = null;
        $this->formError     = '';
    }

    public function addSyaratRow(): void
    {
        $this->formSyarat[] = ['uraian' => ''];
    }

    public function removeSyaratRow(int $idx): void
    {
        if (count($this->formSyarat) <= 1) {
            return;
        }
        unset($this->formSyarat[$idx]);
        $this->formSyarat = array_values($this->formSyarat);
    }

    public function addDokumenRow(): void
    {
        $this->formDokumen[] = ['nama_dokumen' => '', 'format' => 'PDF/JPG/PNG'];
    }

    public function removeDokumenRow(int $idx): void
    {
        if (count($this->formDokumen) <= 1) {
            return;
        }
        unset($this->formDokumen[$idx]);
        $this->formDokumen = array_values($this->formDokumen);
    }

    public function addAlurRow(): void
    {
        $this->formAlur[] = ['tahap' => ''];
    }

    public function removeAlurRow(int $idx): void
    {
        if (count($this->formAlur) <= 1) {
            return;
        }
        unset($this->formAlur[$idx]);
        $this->formAlur = array_values($this->formAlur);
    }

    public function moveAlurRow(int $idx, int $dir): void
    {
        $target = $idx + $dir;
        if (! isset($this->formAlur[$idx]) || ! isset($this->formAlur[$target])) {
            return;
        }

        $temp = $this->formAlur[$idx];
        $this->formAlur[$idx] = $this->formAlur[$target];
        $this->formAlur[$target] = $temp;
        $this->formAlur = array_values($this->formAlur);
    }

    public function saveForm(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $this->formError = '';

        $nama  = trim($this->formNama);
        $sla   = trim($this->formSla);
        $biaya = trim($this->formBiaya);

        if ($nama === '' || $sla === '' || $biaya === '') {
            $this->formError = 'Nama Jenis Layanan, Estimasi SLA, dan Biaya Layanan wajib diisi.';
            return;
        }

        $syarat = array_values(array_filter(
            array_map(fn ($r) => ['uraian' => trim((string) ($r['uraian'] ?? ''))], $this->formSyarat),
            fn ($r) => $r['uraian'] !== ''
        ));
        if (empty($syarat)) {
            $syarat = [['uraian' => 'Sesuai ketentuan layanan yang berlaku']];
        }

        $dokumen = array_values(array_filter(
            array_map(fn ($r) => [
                'nama_dokumen' => trim((string) ($r['nama_dokumen'] ?? '')),
                'format'       => in_array(($r['format'] ?? ''), ['PDF', 'PDF/JPG/PNG'], true) ? $r['format'] : 'PDF/JPG/PNG',
            ], $this->formDokumen),
            fn ($r) => $r['nama_dokumen'] !== ''
        ));
        if (empty($dokumen)) {
            $dokumen = [['nama_dokumen' => 'Berkas Persyaratan', 'format' => 'PDF']];
        }

        $alur = array_values(array_filter(
            array_map(fn ($r) => ['tahap' => trim((string) ($r['tahap'] ?? ''))], $this->formAlur),
            fn ($r) => $r['tahap'] !== ''
        ));
        if (empty($alur)) {
            $alur = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
        }

        $payload = [
            'kategori_seksi' => $this->isSeksiLocked() ? (string) auth()->user()->seksi : $this->formKategori,
            'nama'           => $nama,
            'estimasi_sla'   => $sla,
            'biaya'          => $biaya,
            'is_active'      => $this->formIsActive,
            'syarat'         => $syarat,
            'dokumen_wajib'  => $dokumen,
            'alur_pelayanan' => $alur,
        ];

        if ($this->editId) {
            $svc = static::getScopedQuery()->find($this->editId);
            if ($svc) {
                $svc->update($payload);
            }
            $msg = 'Master layanan berhasil diperbarui.';
        } else {
            Layanan::create($payload);
            $msg = 'Layanan baru berhasil ditambahkan.';
        }

        $this->closeFormModal();
        Notification::make()->title($msg)->success()->send();
    }

    public function confirmDeleteSingle(int $id): void
    {
        if (! $this->canManage()) {
            return;
        }

        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $this->deleteMode         = 'single';
        $this->deleteTargetId     = $svc->id;
        $this->deleteModalTitle   = 'Hapus Master Layanan';
        $this->deleteModalMessage = 'Yakin ingin menghapus layanan "' . $svc->nama . '"? Data permohonan terkait layanan ini juga akan terpengaruh.';
        $this->showDeleteModal    = true;
    }

    public function confirmDeleteBulk(): void
    {
        if (! $this->canManage() || empty($this->selectedIds)) {
            return;
        }

        $count = count($this->selectedIds);
        $this->deleteMode         = 'bulk';
        $this->deleteTargetId     = null;
        $this->deleteModalTitle   = 'Hapus Layanan Terpilih';
        $this->deleteModalMessage = "Hapus {$count} layanan yang dipilih dari Master Layanan?";
        $this->showDeleteModal    = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteTargetId  = null;
    }

    public function executeDelete(): void
    {
        if (! $this->canManage()) {
            return;
        }

        if ($this->deleteMode === 'bulk') {
            $ids = array_map('intval', $this->selectedIds);
            $count = static::getScopedQuery()->whereIn('id', $ids)->delete();
            $this->selectedIds = [];
            $this->selectAll   = false;
            Notification::make()->title("{$count} layanan berhasil dihapus.")->success()->send();
        } elseif ($this->deleteTargetId) {
            $svc = static::getScopedQuery()->find($this->deleteTargetId);
            if ($svc) {
                $svc->delete();
                $this->selectedIds = array_values(array_filter(
                    $this->selectedIds,
                    fn ($x) => (int) $x !== $this->deleteTargetId
                ));
                Notification::make()->title('Layanan berhasil dihapus.')->success()->send();
            }
        }

        $this->cancelDelete();
    }

    public static function getNavigationGroup(): string | \UnitEnum | null
    {
        return 'Pengaturan & Akses';
    }
}
