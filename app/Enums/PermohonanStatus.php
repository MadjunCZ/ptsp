<?php

namespace App\Enums;

enum PermohonanStatus: int
{
    case MENUNGGU_PTSP         = 1;
    case DITERIMA_PTSP         = 2;
    case DALAM_PROSES_SEKSI    = 3;
    case SUDAH_DITINDAKLANJUTI = 4;
    case PERBAIKAN             = 5;

    /**
     * Mengembalikan label resmi bahasa Indonesia untuk ditampilkan ke pengguna.
     */
    public function label(?string $seksiLabel = null): string
    {
        return match ($this) {
            self::MENUNGGU_PTSP         => 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)',
            self::DITERIMA_PTSP         => 'Diterima (PTSP)',
            self::DALAM_PROSES_SEKSI    => $seksiLabel ? "Dalam Proses (Seksi {$seksiLabel})" : 'Dalam Proses (Seksi)',
            self::SUDAH_DITINDAKLANJUTI => 'Sudah Ditindaklanjuti',
            self::PERBAIKAN             => 'Perbaikan',
        };
    }

    /**
     * Daftar opsi dropdown untuk Filament / Blade (value integer => label teks).
     *
     * @return array<int, string>
     */
    public static function options(bool $excludeMenungguPtsp = false): array
    {
        $items = [];
        foreach (self::cases() as $case) {
            if ($excludeMenungguPtsp && $case === self::MENUNGGU_PTSP) {
                continue;
            }
            $items[$case->value] = $case->value . '. ' . $case->label();
        }
        return $items;
    }

    /**
     * Mengonversi nilai lama (string maupun int) menjadi kode integer valid (1-5).
     */
    public static function normalizeToInt(int|string|null $raw): int
    {
        if (is_int($raw) && self::tryFrom($raw) !== null) {
            return $raw;
        }

        $val = trim((string) $raw);
        if (is_numeric($val) && self::tryFrom((int) $val) !== null) {
            return (int) $val;
        }

        return match (true) {
            $val === 'Diterima (PTSP)'          => self::DITERIMA_PTSP->value,
            str_starts_with($val, 'Dalam Proses') => self::DALAM_PROSES_SEKSI->value,
            $val === 'Sudah Ditindaklanjuti'    => self::SUDAH_DITINDAKLANJUTI->value,
            $val === 'Perbaikan'                => self::PERBAIKAN->value,
            default                             => self::MENUNGGU_PTSP->value,
        };
    }

    /**
     * Mengembalikan palet warna hex (background, text, border, accent) per status.
     *
     * @return array{bg: string, text: string, border: string, accent: string, filament: string}
     */
    public function colors(): array
    {
        return match ($this) {
            self::MENUNGGU_PTSP => [
                'bg'       => '#fef3c7',
                'text'     => '#92400e',
                'border'   => '#fcd34d',
                'accent'   => '#f59e0b',
                'filament' => 'warning',
            ],
            self::DITERIMA_PTSP => [
                'bg'       => '#e0f2fe',
                'text'     => '#075985',
                'border'   => '#7dd3fc',
                'accent'   => '#0284c7',
                'filament' => 'info',
            ],
            self::DALAM_PROSES_SEKSI => [
                'bg'       => '#e0e7ff',
                'text'     => '#3730a3',
                'border'   => '#a5b4fc',
                'accent'   => '#4f46e5',
                'filament' => 'primary',
            ],
            self::SUDAH_DITINDAKLANJUTI => [
                'bg'       => '#d1fae5',
                'text'     => '#065f46',
                'border'   => '#6ee7b7',
                'accent'   => '#059669',
                'filament' => 'success',
            ],
            self::PERBAIKAN => [
                'bg'       => '#ffe4e6',
                'text'     => '#9f1239',
                'border'   => '#fda4af',
                'accent'   => '#e11d48',
                'filament' => 'danger',
            ],
        };
    }

    /**
     * Mengembalikan inline CSS siap pakai untuk badge maupun dropdown <select> status.
     */
    public function badgeStyle(): string
    {
        $c = $this->colors();
        return "background-color:{$c['bg']};color:{$c['text']};border-color:{$c['border']};";
    }
}
