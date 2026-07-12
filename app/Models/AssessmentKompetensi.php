<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentKompetensi extends Model
{
    use HasFactory;

    protected $table = 'assessment_kompetensi';

    protected $fillable = [
        'pegawai_id',
        'indikator_kompetensi_id',
        'jawaban',
        'periode_tahun',
        'status',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(IndikatorKompetensi::class, 'indikator_kompetensi_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Dikirim',
            'verified' => 'Diverifikasi',
            default => 'Tidak Diketahui',
        };
    }
}
