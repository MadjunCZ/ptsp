<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Throwable;

class KategoriSeksi extends Model
{
    protected $table = 'kategori_seksis';

    protected $fillable = [
        'kode',
        'nama',
        'subjudul',
        'warna',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'urutan'    => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Daftar palet warna lencana yang tersedia untuk Kategori Seksi.
     *
     * @return array<string, array{label: string, style: string, tailwind: string}>
     */
    public static function colorPresets(): array
    {
        return [
            'slate' => [
                'label'    => 'Abu-Abu (Slate)',
                'style'    => 'background:#f1f5f9;color:#334155;border-color:#cbd5e1;',
                'tailwind' => 'bg-slate-100 text-slate-700 border-slate-200',
            ],
            'emerald' => [
                'label'    => 'Hijau (Emerald)',
                'style'    => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
                'tailwind' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            ],
            'sky' => [
                'label'    => 'Biru Langit (Sky)',
                'style'    => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
                'tailwind' => 'bg-sky-100 text-sky-800 border-sky-200',
            ],
            'amber' => [
                'label'    => 'Kuning Emas (Amber)',
                'style'    => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
                'tailwind' => 'bg-amber-100 text-amber-800 border-amber-200',
            ],
            'violet' => [
                'label'    => 'Ungu (Violet)',
                'style'    => 'background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;',
                'tailwind' => 'bg-violet-100 text-violet-800 border-violet-200',
            ],
            'rose' => [
                'label'    => 'Merah Mawar (Rose)',
                'style'    => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
                'tailwind' => 'bg-rose-100 text-rose-800 border-rose-200',
            ],
            'pink' => [
                'label'    => 'Merah Muda (Pink)',
                'style'    => 'background:#fce7f3;color:#9d174d;border-color:#fbcfe8;',
                'tailwind' => 'bg-pink-100 text-pink-800 border-pink-200',
            ],
            'indigo' => [
                'label'    => 'Biru Indigo (Indigo)',
                'style'    => 'background:#e0e7ff;color:#3730a3;border-color:#c7d2fe;',
                'tailwind' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            ],
        ];
    }

    /**
     * Daftar 7 kategori bawaan sebagai fallback apabila tabel belum dimigrasi.
     *
     * @return array<int, array{kode: string, nama: string, subjudul: string, warna: string, urutan: int, is_active: bool}>
     */
    public static function defaultSeedItems(): array
    {
        return [
            ['kode' => 'SEKJEN',          'nama' => 'SEKJEN',          'subjudul' => 'Subbag Tata Usaha & Kepegawaian',       'warna' => 'slate',   'urutan' => 1, 'is_active' => true],
            ['kode' => 'BIMAS_ISLAM',     'nama' => 'BIMAS ISLAM',     'subjudul' => 'Bimbingan Masyarakat Islam & KUA',      'warna' => 'emerald', 'urutan' => 2, 'is_active' => true],
            ['kode' => 'PENDMA',          'nama' => 'PENDMA',          'subjudul' => 'Pendidikan Madrasah (MI/MTs/MA)',       'warna' => 'sky',     'urutan' => 3, 'is_active' => true],
            ['kode' => 'PAIS',            'nama' => 'PAIS',            'subjudul' => 'Pendidikan Agama Islam Sekolah Umum',   'warna' => 'amber',   'urutan' => 4, 'is_active' => true],
            ['kode' => 'PD_PONTREN',      'nama' => 'PD PONTREN',      'subjudul' => 'Pendidikan Diniyah & Pondok Pesantren', 'warna' => 'violet',  'urutan' => 5, 'is_active' => true],
            ['kode' => 'LAYANAN_KRISTEN', 'nama' => 'LAYANAN KRISTEN', 'subjudul' => 'Penyelenggara Bimas Kristen',           'warna' => 'rose',    'urutan' => 6, 'is_active' => true],
            ['kode' => 'LAYANAN_KATOLIK', 'nama' => 'LAYANAN KATOLIK', 'subjudul' => 'Penyelenggara Bimas Katolik',           'warna' => 'pink',    'urutan' => 7, 'is_active' => true],
        ];
    }

    /**
     * Relasi ke tabel layanans berdasarkan kolom kategori_seksi -> kode.
     */
    public function layanans(): HasMany
    {
        return $this->hasMany(Layanan::class, 'kategori_seksi', 'kode');
    }

    /**
     * Mengambil koleksi Kategori Seksi aktif sesuai urutan.
     *
     * @return Collection<int, self>
     */
    public static function activeList(): Collection
    {
        try {
            if (Schema::hasTable('kategori_seksis')) {
                return static::query()
                    ->where('is_active', true)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get();
            }
        } catch (Throwable) {
            // Gunakan fallback di bawah
        }

        $items = array_map(
            static fn (array $row): self => (new self())->forceFill($row),
            self::defaultSeedItems()
        );

        return new Collection($items);
    }

    /**
     * Mengembalikan daftar kode kategori seksi yang aktif (array string).
     *
     * @return array<int, string>
     */
    public static function activeCodes(): array
    {
        return self::activeList()
            ->pluck('kode')
            ->map(static fn ($c): string => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Mengembalikan pasangan [kode => nama] untuk dropdown filter & form.
     *
     * @return array<string, string>
     */
    public static function optionsMap(bool $onlyActive = false, bool $withSubjudul = false): array
    {
        try {
            if (Schema::hasTable('kategori_seksis')) {
                $query = static::query()->orderBy('urutan')->orderBy('id');
                if ($onlyActive) {
                    $query->where('is_active', true);
                }

                $map = [];
                foreach ($query->get() as $row) {
                    $map[$row->kode] = ($withSubjudul && ! empty($row->subjudul))
                        ? "{$row->nama} ({$row->subjudul})"
                        : $row->nama;
                }

                if ($onlyActive || ! empty($map)) {
                    return $map;
                }
            }
        } catch (Throwable) {
            // Fallback ke defaultSeedItems
        }

        $map = [];
        foreach (self::defaultSeedItems() as $row) {
            if ($onlyActive && empty($row['is_active'])) {
                continue;
            }
            $map[$row['kode']] = ($withSubjudul && ! empty($row['subjudul']))
                ? "{$row['nama']} ({$row['subjudul']})"
                : $row['nama'];
        }

        return $map;
    }

    /**
     * Mengembalikan label tampilan dan inline CSS badge berdasarkan kode seksi.
     *
     * @return array{label: string, style: string, tailwind: string}
     */
    public static function badgeMeta(?string $kode): array
    {
        $key = strtoupper(trim((string) $kode));
        $presets = self::colorPresets();

        try {
            if ($key !== '' && Schema::hasTable('kategori_seksis')) {
                static $cache = null;
                if ($cache === null) {
                    $cache = static::query()->get()->keyBy('kode');
                }
                if ($cache->has($key)) {
                    $row = $cache->get($key);
                    $preset = $presets[$row->warna] ?? $presets['slate'];

                    return [
                        'label'    => $row->nama,
                        'style'    => $preset['style'],
                        'tailwind' => $preset['tailwind'],
                    ];
                }
            }
        } catch (Throwable) {
            // Lanjut ke fallback statis
        }

        $fallbackColor = match ($key) {
            'BIMAS_ISLAM'     => 'emerald',
            'PENDMA'          => 'sky',
            'PAIS'            => 'amber',
            'PD_PONTREN'      => 'violet',
            'LAYANAN_KRISTEN' => 'rose',
            'LAYANAN_KATOLIK' => 'pink',
            default           => 'slate',
        };
        $preset = $presets[$fallbackColor];

        return [
            'label'    => $key !== '' ? str_replace('_', ' ', $key) : 'SEKJEN',
            'style'    => $preset['style'],
            'tailwind' => $preset['tailwind'],
        ];
    }
}
