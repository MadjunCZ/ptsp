<?php

namespace App\Filament\Pages;

use App\Models\KategoriSeksi;
use App\Models\Layanan;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

class KategoriSeksiPage extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Master Seksi';
    protected static ?string $title = 'Master Seksi / Penyelenggara';
    protected static ?string $slug = 'kategori-seksi';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.kategori-seksi';

    public string $search = '';
    public string $statusFilter = 'ALL';

    // State Modal Tambah / Edit
    public bool $showFormModal = false;
    public ?int $editId = null;
    public string $formKode = '';
    public string $formNama = '';
    public string $formSubjudul = '';
    public string $formWarna = 'emerald';
    public int $formUrutan = 1;
    public bool $formIsActive = true;

    // State Modal Konfirmasi Hapus
    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNama = '';

    /**
     * Hanya Super Admin & PTSP (bukan Operator Seksi saja) yang dapat mengakses menu ini.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole')) {
            return $user->hasAnyRole(['Super Admin', 'PTSP']);
        }

        return true;
    }

    public function canManage(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole')) {
            return $user->hasRole('Super Admin');
        }

        return true;
    }

    /**
     * @return Collection<int, KategoriSeksi>
     */
    #[Computed]
    public function items(): Collection
    {
        $query = KategoriSeksi::query()
            ->orderBy('urutan')
            ->orderBy('id');

        if (Schema::hasTable('layanans')) {
            $query->withCount([
                'layanans',
                'layanans as active_layanans_count' => fn ($q) => $q->where('is_active', true),
            ]);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('nama', 'like', "%{$q}%")
                    ->orWhere('subjudul', 'like', "%{$q}%");
            });
        }

        if ($this->statusFilter === 'ACTIVE') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'INACTIVE') {
            $query->where('is_active', false);
        }

        return $query->get();
    }

    public function openCreateModal(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $nextUrutan = ((int) KategoriSeksi::max('urutan')) + 1;

        $this->editId       = null;
        $this->formKode     = '';
        $this->formNama     = '';
        $this->formSubjudul = '';
        $this->formWarna    = 'emerald';
        $this->formUrutan   = max(1, $nextUrutan);
        $this->formIsActive = true;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        if (! $this->canManage()) {
            return;
        }

        $row = KategoriSeksi::find($id);
        if (! $row) {
            return;
        }

        $this->editId       = $row->id;
        $this->formKode     = $row->kode;
        $this->formNama     = $row->nama;
        $this->formSubjudul = (string) ($row->subjudul ?? '');
        $this->formWarna    = $row->warna ?: 'emerald';
        $this->formUrutan   = (int) ($row->urutan ?? 1);
        $this->formIsActive = (bool) $row->is_active;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editId = null;
        $this->resetValidation();
    }

    public function updatedFormNama(string $value): void
    {
        if ($this->editId === null && trim($this->formKode) === '') {
            $this->formKode = Str::upper(Str::slug($value, '_'));
        }
    }

    public function save(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $this->formKode = Str::upper(trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $this->formKode) ?? '', '_'));
        $this->formNama = trim($this->formNama);
        $this->formSubjudul = trim($this->formSubjudul);

        $this->validate([
            'formKode'     => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Z0-9_]+$/',
                Rule::unique('kategori_seksis', 'kode')->ignore($this->editId),
            ],
            'formNama'     => ['required', 'string', 'max:120'],
            'formSubjudul' => ['nullable', 'string', 'max:200'],
            'formWarna'    => ['required', 'string', Rule::in(array_keys(KategoriSeksi::colorPresets()))],
            'formUrutan'   => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'formKode.required' => 'Kode Seksi wajib diisi (contoh: BIMAS_ISLAM).',
            'formKode.regex'    => 'Kode Seksi hanya boleh berisi huruf kapital, angka, dan garis bawah (_).',
            'formKode.unique'   => 'Kode Seksi sudah terdaftar, gunakan kode lain.',
            'formNama.required' => 'Nama Kategori Seksi / Penyelenggara wajib diisi.',
        ]);

        if ($this->editId !== null) {
            $row = KategoriSeksi::findOrFail($this->editId);
            $oldKode = $row->kode;

            $row->update([
                'kode'      => $this->formKode,
                'nama'      => $this->formNama,
                'subjudul'  => $this->formSubjudul !== '' ? $this->formSubjudul : null,
                'warna'     => $this->formWarna,
                'urutan'    => $this->formUrutan,
                'is_active' => $this->formIsActive,
            ]);

            // Sinkronkan relasi kode jika kode seksi diubah
            if ($oldKode !== $this->formKode && Schema::hasTable('layanans')) {
                Layanan::where('kategori_seksi', $oldKode)
                    ->update(['kategori_seksi' => $this->formKode]);
            }

            Notification::make()
                ->title("Kategori \"{$row->nama}\" berhasil diperbarui.")
                ->success()
                ->send();
        } else {
            $row = KategoriSeksi::create([
                'kode'      => $this->formKode,
                'nama'      => $this->formNama,
                'subjudul'  => $this->formSubjudul !== '' ? $this->formSubjudul : null,
                'warna'     => $this->formWarna,
                'urutan'    => $this->formUrutan,
                'is_active' => $this->formIsActive,
            ]);

            Notification::make()
                ->title("Kategori \"{$row->nama}\" berhasil ditambahkan.")
                ->success()
                ->send();
        }

        $this->closeFormModal();
        unset($this->items);
    }

    public function toggleActive(int $id): void
    {
        if (! $this->canManage()) {
            return;
        }

        $row = KategoriSeksi::find($id);
        if (! $row) {
            return;
        }

        $row->update(['is_active' => ! $row->is_active]);
        unset($this->items);

        Notification::make()
            ->title("Kategori \"{$row->nama}\" " . ($row->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.')
            ->success()
            ->send();
    }

    public function confirmDelete(int $id): void
    {
        if (! $this->canManage()) {
            return;
        }

        $row = KategoriSeksi::find($id);
        if (! $row) {
            return;
        }

        $this->deleteId = $row->id;
        $this->deleteNama = $row->nama;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deleteId = null;
        $this->deleteNama = '';
    }

    public function executeDelete(): void
    {
        if (! $this->canManage() || ! $this->deleteId) {
            return;
        }

        $row = KategoriSeksi::find($this->deleteId);
        if (! $row) {
            $this->closeDeleteModal();
            return;
        }

        $usedCount = Schema::hasTable('layanans')
            ? Layanan::where('kategori_seksi', $row->kode)->count()
            : 0;

        if ($usedCount > 0) {
            $this->closeDeleteModal();
            Notification::make()
                ->title("Tidak dapat menghapus \"{$row->nama}\" karena masih memiliki {$usedCount} jenis layanan.")
                ->danger()
                ->send();
            return;
        }

        $nama = $row->nama;
        $row->delete();
        $this->closeDeleteModal();
        unset($this->items);

        Notification::make()
            ->title("Kategori \"{$nama}\" berhasil dihapus.")
            ->success()
            ->send();
    }

    public static function getNavigationGroup(): string | \UnitEnum | null
    {
        return 'Pengaturan & Akses';
    }
}
