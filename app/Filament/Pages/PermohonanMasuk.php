<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\PermohonanLog;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

class PermohonanMasuk extends Page
{
    use WithFileUploads;
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Permohonan Masuk';
    protected static ?string $title = 'Permohonan Masuk';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.permohonan-masuk';

    // Filter & Pagination Tabel
    public string $search = '';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public int $perPage = 5;

    // State Modal Detail Permohonan
    public bool $showDetailModal = false;
    public ?int $activeId = null;
    public string $detailStatus = '';
    public string $detailCatatan = '';
    public array $detailDocs = [];
    public ?string $detailResultPath = null;
    public ?string $detailResultName = null;
    public $dokumenHasilUpload = null;
    public string $detailError = '';

    // State Modal Preview Berkas
    public bool $showPreviewModal = false;
    public string $previewTitle = '';
    public string $previewFilename = '';
    public string $previewUrl = '';
    public string $previewMode = 'demo';

    // State Modal Konfirmasi Hapus
    public bool $showDeleteModal = false;
    public ?int $deleteTargetId = null;
    public string $deleteTargetTicket = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && (
            $user->isSuperAdmin()
            || $user->can('permohonan.view_all')
            || $user->can('permohonan.view_seksi')
        );
    }

    public static function getScopedQuery(): Builder
    {
        $query = Permohonan::query()->with('layanan');
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $user->seksi));
            $query->where('status', '!=', 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)');
        }

        return $query;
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
                ->whereIn('status', ['Diterima (PTSP)', 'Dalam Proses (Seksi)'])
                ->count();

            return $count > 0 ? (string) $count : null;
        }

        $count = static::getScopedQuery()
            ->where('status', 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public function mount(): void
    {
        $ticket = trim((string) request('ticket', ''));
        if ($ticket !== '') {
            $record = static::getScopedQuery()->where('no_tiket', $ticket)->first();
            if ($record) {
                $this->openDetail($record->id);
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

    public function canEditStatus(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->can('permohonan.approve_ptsp')
            || $user->can('permohonan.process_seksi')
            || $user->can('permohonan.upload_hasil')
            || $user->can('permohonan.request_revision');
    }

    public function canDeleteRecord(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('permohonan.delete'));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly());
    }

    public function filterByKpi(string $status): void
    {
        $this->statusFilter = $this->statusFilter === $status ? 'ALL' : $status;
        $this->resetPage();
    }

    public function getKpiProperty(): array
    {
        $base = static::getScopedQuery();

        return [
            'menunggu'  => (clone $base)->where('status', Permohonan::STATUS_MENUNGGU)->count(),
            'diterima'  => (clone $base)->where('status', Permohonan::STATUS_DITERIMA)->count(),
            'proses'    => (clone $base)->where('status', Permohonan::STATUS_PROSES)->count(),
            'selesai'   => (clone $base)->where('status', Permohonan::STATUS_SELESAI)->count(),
            'perbaikan' => (clone $base)->where('status', Permohonan::STATUS_PERBAIKAN)->count(),
        ];
    }

    public function getRecordsProperty()
    {
        $query = static::getScopedQuery()->latest('created_at');

        if (! $this->isSeksiLocked() && $this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $query->where('status', $this->statusFilter);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function (Builder $sub) use ($q) {
                $sub->where('no_tiket', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('no_wa', 'like', "%{$q}%")
                    ->orWhere('asal_instansi', 'like', "%{$q}%")
                    ->orWhereHas('layanan', fn (Builder $lq) => $lq->where('nama', 'like', "%{$q}%"));
            });
        }

        return $query->paginate($this->perPage);
    }

    public function getActiveRecordProperty(): ?Permohonan
    {
        if (! $this->activeId) {
            return null;
        }

        return static::getScopedQuery()
            ->with(['layanan', 'logs.user'])
            ->find($this->activeId);
    }

    public function quickUpdateStatus(int $id, string $newStatus): void
    {
        if (! $this->canEditStatus()) {
            Notification::make()->title('Anda tidak memiliki izin mengubah status permohonan.')->danger()->send();
            return;
        }

        $record = static::getScopedQuery()->with('layanan')->find($id);
        if (! $record) {
            return;
        }

        // Status Selesai (wajib upload hasil) & Perbaikan (wajib catatan & pilih berkas) -> buka Modal Detail
        if ($newStatus === Permohonan::STATUS_SELESAI || $newStatus === Permohonan::STATUS_PERBAIKAN) {
            $this->openDetail($record->id, $newStatus);
            Notification::make()
                ->title($newStatus === Permohonan::STATUS_SELESAI
                    ? 'Unggah dokumen tindak lanjut terlebih dahulu untuk menyelesaikan layanan.'
                    : 'Tandai berkas yang perlu diperbaiki & isi catatan alasan perbaikan.')
                ->warning()
                ->send();
            return;
        }

        $record->update([
            'status'           => $newStatus,
            'has_new_revision' => false,
        ]);

        PermohonanLog::create([
            'permohonan_id' => $record->id,
            'user_id'       => auth()->id(),
            'status'        => $record->fresh()->display_status,
            'keterangan'    => 'Status diperbarui oleh ' . (auth()->user()->name ?? 'Petugas PTSP') . '.',
        ]);

        Notification::make()
            ->title("Status {$record->no_tiket} diperbarui menjadi {$record->fresh()->display_status}.")
            ->success()
            ->send();
    }

    public function openDetail(int $id, ?string $presetStatus = null): void
    {
        $record = static::getScopedQuery()->with(['layanan', 'logs.user'])->find($id);
        if (! $record) {
            return;
        }

        $this->activeId           = $record->id;
        $this->detailStatus       = $presetStatus ?: $record->status;
        $this->detailCatatan      = (string) ($record->catatan_petugas ?? '');
        $this->detailResultPath   = $record->dokumen_hasil_path;
        $this->detailResultName   = $record->dokumen_hasil_nama ?: ($record->dokumen_hasil_path ? basename($record->dokumen_hasil_path) : null);
        $this->dokumenHasilUpload = null;
        $this->detailError        = '';

        $docs = is_array($record->dokumen_paths) ? $record->dokumen_paths : [];
        $this->detailDocs = array_values(array_map(fn ($d) => [
            'label'              => $d['label'] ?? 'Dokumen',
            'file_name'          => $d['file_name'] ?? '-',
            'path'               => $d['path'] ?? '',
            'status'             => $d['status'] ?? 'valid',
            'note'               => $d['note'] ?? '',
            'previous_file_name' => $d['previous_file_name'] ?? '',
        ], $docs));

        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal    = false;
        $this->activeId           = null;
        $this->dokumenHasilUpload = null;
        $this->detailError        = '';
    }

    public function setDocStatus(int $idx, string $status): void
    {
        if (! $this->canEditStatus() || ! isset($this->detailDocs[$idx])) {
            return;
        }

        $this->detailDocs[$idx]['status'] = $status;
        if ($status !== 'revision') {
            $this->detailDocs[$idx]['note'] = '';
        } else {
            $this->detailStatus = Permohonan::STATUS_PERBAIKAN;
        }
    }

    public function appendQuickNote(string $text): void
    {
        $cur = trim($this->detailCatatan);
        $this->detailCatatan = $cur !== '' ? ($cur . ' ' . $text) : $text;
    }

    public function saveDetail(): void
    {
        if (! $this->canEditStatus()) {
            return;
        }

        $record = static::getScopedQuery()->with('layanan')->find($this->activeId);
        if (! $record) {
            return;
        }

        $this->detailError = '';
        $catatan = trim($this->detailCatatan);

        if ($this->detailStatus === Permohonan::STATUS_PERBAIKAN && $catatan === '') {
            $this->detailError = 'Wajib mengisi Catatan Alasan Perbaikan agar pemohon mengetahui kekurangan berkasnya.';
            return;
        }

        if ($this->detailStatus === Permohonan::STATUS_SELESAI && ! $this->dokumenHasilUpload && empty($this->detailResultPath)) {
            $this->detailError = 'Wajib mengunggah Dokumen Tindak Lanjut sebelum mengubah status ke Sudah Ditindaklanjuti.';
            return;
        }

        $resultPath = $this->detailResultPath;
        $resultName = $this->detailResultName;

        if ($this->dokumenHasilUpload) {
            $this->validate([
                'dokumenHasilUpload' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ], [
                'dokumenHasilUpload.mimes' => 'Dokumen tindak lanjut harus berformat PDF, JPG, atau PNG.',
                'dokumenHasilUpload.max'   => 'Ukuran dokumen tindak lanjut maksimal 5 MB.',
            ]);

            $resultPath = $this->dokumenHasilUpload->store('dokumen-hasil-ptsp', 'public');
            $resultName = $this->dokumenHasilUpload->getClientOriginalName();
        }

        $record->update([
            'status'             => $this->detailStatus,
            'catatan_petugas'    => $catatan !== '' ? $catatan : null,
            'dokumen_paths'      => $this->detailDocs,
            'dokumen_hasil_path' => $resultPath,
            'dokumen_hasil_nama' => $resultName,
            'has_new_revision'   => false,
        ]);

        $fresh = $record->fresh(['layanan']);
        PermohonanLog::create([
            'permohonan_id' => $record->id,
            'user_id'       => auth()->id(),
            'status'        => $fresh->display_status,
            'keterangan'    => $catatan !== ''
                ? $catatan
                : ($this->detailStatus === Permohonan::STATUS_SELESAI
                    ? 'Dokumen tindak lanjut telah diterbitkan.'
                    : 'Status diperbarui oleh ' . (auth()->user()->name ?? 'Petugas PTSP') . '.'),
        ]);

        $ticket = $record->no_tiket;
        $this->closeDetail();

        Notification::make()
            ->title("Perubahan tiket {$ticket} berhasil disimpan.")
            ->success()
            ->send();
    }

    public function openDocPreview(int $idx): void
    {
        if (! isset($this->detailDocs[$idx])) {
            return;
        }

        $doc = $this->detailDocs[$idx];
        $this->openPreviewWindow(
            $doc['label'] ?? 'Berkas Unggahan',
            $doc['file_name'] ?? '-',
            $doc['path'] ?? ''
        );
    }

    public function openResultPreview(): void
    {
        if ($this->dokumenHasilUpload) {
            $name = $this->dokumenHasilUpload->getClientOriginalName();
            $isImg = str_starts_with((string) $this->dokumenHasilUpload->getMimeType(), 'image/');
            $this->previewTitle    = 'Dokumen Tindak Lanjut (Baru Diunggah)';
            $this->previewFilename = $name;
            $this->previewUrl      = $isImg ? $this->dokumenHasilUpload->temporaryUrl() : '';
            $this->previewMode     = $isImg ? 'image' : 'pending_pdf';
            $this->showPreviewModal = true;
            return;
        }

        if (! empty($this->detailResultPath)) {
            $this->openPreviewWindow(
                'Dokumen Tindak Lanjut Permohonan',
                $this->detailResultName ?: basename($this->detailResultPath),
                $this->detailResultPath
            );
        }
    }

    protected function openPreviewWindow(string $title, string $filename, string $path): void
    {
        $this->previewTitle    = $title;
        $this->previewFilename = $filename;
        $this->previewUrl      = '';
        $this->previewMode     = 'demo';

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            $url = Storage::disk('public')->url($path);
            $ext = strtolower(pathinfo($filename ?: $path, PATHINFO_EXTENSION));
            $this->previewUrl = $url;
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $this->previewMode = 'image';
            } elseif ($ext === 'pdf') {
                $this->previewMode = 'pdf';
            } else {
                $this->previewMode = 'download';
            }
        }

        $this->showPreviewModal = true;
    }

    public function closePreview(): void
    {
        $this->showPreviewModal = false;
    }

    public function confirmDelete(int $id): void
    {
        if (! $this->canDeleteRecord()) {
            return;
        }

        $record = static::getScopedQuery()->find($id);
        if (! $record) {
            return;
        }

        $this->deleteTargetId     = $record->id;
        $this->deleteTargetTicket = $record->no_tiket;
        $this->showDeleteModal    = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal    = false;
        $this->deleteTargetId     = null;
        $this->deleteTargetTicket = '';
    }

    public function executeDelete(): void
    {
        if (! $this->canDeleteRecord() || ! $this->deleteTargetId) {
            return;
        }

        $record = static::getScopedQuery()->find($this->deleteTargetId);
        if ($record) {
            $ticket = $record->no_tiket;
            $record->delete();
            Notification::make()->title("Permohonan {$ticket} berhasil dihapus.")->success()->send();
        }

        $this->cancelDelete();
    }

    public function getPerbaikanSignedUrl(Permohonan $record): string
    {
        return URL::temporarySignedRoute(
            'ptsp.perbaikan.show',
            now()->addDays(3),
            ['no_tiket' => $record->no_tiket]
        );
    }

    public function getTandaTerimaSignedUrl(Permohonan $record): string
    {
        return URL::temporarySignedRoute(
            'ptsp.tanda-terima',
            now()->addDays(1),
            ['no_tiket' => $record->no_tiket]
        );
    }

    public function buildWaPerbaikanMessage(Permohonan $record): string
    {
        $note = trim($this->detailCatatan) !== '' ? trim($this->detailCatatan) : 'Mohon melengkapi berkas persyaratan.';
        $flagged = array_values(array_filter($this->detailDocs, fn ($d) => ($d['status'] ?? '') === 'revision'));
        $filesText = '';
        if (count($flagged) > 0) {
            $lines = array_map(
                fn ($d) => '- ' . ($d['label'] ?? 'Berkas') . (! empty($d['note']) ? ' (' . $d['note'] . ')' : ''),
                $flagged
            );
            $filesText = "\nBerkas perlu diunggah ulang:\n" . implode("\n", $lines);
        }

        $link = $this->getPerbaikanSignedUrl($record);

        return "Yth. {$record->nama_lengkap},\n"
            . "Permohonan PTSP Kemenag Kab. Nganjuk Anda dengan No. Tiket *{$record->no_tiket}* (" . ($record->layanan->nama ?? '-') . ") berstatus *PERBAIKAN*.\n\n"
            . "Catatan Petugas: {$note}{$filesText}\n\n"
            . "Silakan unggah ulang berkas melalui tautan berikut:\n{$link}";
    }

    public function buildWaChatUrl(Permohonan $record): string
    {
        $digits = preg_replace('/\D+/', '', (string) $record->no_wa) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($this->buildWaPerbaikanMessage($record));
    }
}