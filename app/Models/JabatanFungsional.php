<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JabatanFungsional extends Model
{
    use HasFactory;

    protected $table = 'jabatan_fungsional';

    protected $fillable = [
        'nama_jabatan',
        'jenjang_jabatan_id',
        'kategori',
        'unit_kerja_id',
    ];

    /**
     * Relasi ke tabel pegawai
     */
    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'jabatan_fungsional_id');
    }



    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function jenjangJabatan(): BelongsTo
    {
        return $this->belongsTo(JenjangJabatan::class, 'jenjang_jabatan_id');
    }

    public function getJenjangAttribute(): ?string
    {
        return $this->jenjangJabatan?->kode;
    }

    /**
     * Get formatted jenjang label
     */
    public function getJenjangLabelAttribute(): string
    {
        return $this->jenjangJabatan?->nama_jenjang ?? '-';
    }

    /**
     * Get nama jabatan with jenjang label
     */
    public function getNamaJabatanLengkapAttribute(): string
    {
        if (empty($this->jenjang)) {
            return $this->nama_jabatan;
        }

        return $this->nama_jabatan . ' - ' . $this->jenjang_label;
    }
}
