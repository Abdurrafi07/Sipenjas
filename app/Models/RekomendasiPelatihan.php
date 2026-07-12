<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekomendasiPelatihan extends Model
{
    use HasFactory;

    protected $table = 'rekomendasi_pelatihan';

    protected $fillable = [
        'kompetensi_id',
        'jenjang_jabatan_id',
        'nama_pelatihan',
        'jenis_pelatihan',
        'bentuk_pelatihan',
        'deskripsi',
        'status',
    ];

    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class);
    }

    public function jenjangJabatan(): BelongsTo
    {
        return $this->belongsTo(JenjangJabatan::class);
    }

    public function getBentukLabelAttribute(): string
    {
        return $this->bentuk_pelatihan === 'klasikal' ? 'Klasikal' : 'Non Klasikal';
    }

    public function pegawai(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Pegawai::class,
            'pegawai_pilihan_pelatihan',
            'rekomendasi_pelatihan_id',
            'pegawai_id'
        )->withPivot('periode_tahun')->withTimestamps();
    }
}
