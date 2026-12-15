<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    public const KATEGORI_OPTIONS = [
        'SEKJEN'          => 'SEKJEN (Subbag Tata Usaha)',
        'BIMAS_ISLAM'     => 'BIMAS ISLAM',
        'PENDMA'          => 'PENDMA (Pendidikan Madrasah)',
        'PAIS'            => 'PAIS (Pendidikan Agama Islam)',
        'PD_PONTREN'      => 'PD PONTREN (Diniyah & Ponpes)',
        'LAYANAN_KRISTEN' => 'LAYANAN KRISTEN',
        'LAYANAN_KATOLIK' => 'LAYANAN KATOLIK',
    ];

    protected $fillable = [
        'kategori_seksi',
        'nama',
        'estimasi_sla',
        'biaya',
        'syarat',
        'dokumen_wajib',
        'alur_pelayanan',
        'is_active',
    ];

    protected $casts = [
        'syarat'         => 'array',
        'dokumen_wajib'  => 'array',
        'alur_pelayanan' => 'array',
        'is_active'      => 'boolean',
    ];

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}