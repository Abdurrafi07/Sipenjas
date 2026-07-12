<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiFile extends Model
{
    use HasFactory;

    protected $table = 'pegawai_files';
    protected $fillable = ['pegawai_id', 'nama_file', 'tipe_file', 'path'];

    /**
     * Get the pegawai that this file belongs to
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
