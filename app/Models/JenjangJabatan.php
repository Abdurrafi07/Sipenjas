<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenjangJabatan extends Model
{
    use HasFactory;

    protected $table = 'jenjang_jabatan';

    protected $fillable = [
        'kode',
        'nama_jenjang',
        'kategori',
        'golongan_min',
        'golongan_max',
        'usia_pensiun',
        'sort_order',
    ];

    public const DEFAULTS = [
        ['kode' => 'ahli_pertama', 'nama_jenjang' => 'Ahli Pertama', 'kategori' => 'Keahlian', 'golongan_min' => 'III/a', 'golongan_max' => 'III/b', 'usia_pensiun' => 58, 'sort_order' => 10],
        ['kode' => 'ahli_muda', 'nama_jenjang' => 'Ahli Muda', 'kategori' => 'Keahlian', 'golongan_min' => 'III/c', 'golongan_max' => 'III/d', 'usia_pensiun' => 58, 'sort_order' => 20],
        ['kode' => 'ahli_madya', 'nama_jenjang' => 'Ahli Madya', 'kategori' => 'Keahlian', 'golongan_min' => 'IV/a', 'golongan_max' => 'IV/c', 'usia_pensiun' => 60, 'sort_order' => 30],
        ['kode' => 'ahli_utama', 'nama_jenjang' => 'Ahli Utama', 'kategori' => 'Keahlian', 'golongan_min' => 'IV/d', 'golongan_max' => 'IV/e', 'usia_pensiun' => 65, 'sort_order' => 40],
    ];

    protected $casts = [
        'usia_pensiun' => 'integer',
        'sort_order' => 'integer',
    ];

    public function jabatanFungsional(): HasMany
    {
        return $this->hasMany(JabatanFungsional::class, 'jenjang_jabatan_id');
    }

    public function getRentangGolonganAttribute(): string
    {
        return $this->golongan_min === $this->golongan_max
            ? $this->golongan_min
            : $this->golongan_min . ' - ' . $this->golongan_max;
    }

    public function standarKompetensi(): HasMany
    {
        return $this->hasMany(StandarKompetensiJabatan::class, 'jenjang_jabatan_id');
    }
}
