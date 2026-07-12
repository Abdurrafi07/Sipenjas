<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property \Illuminate\Support\Carbon|null $tanggal_lahir
 * @property \Illuminate\Support\Carbon|null $tanggal_mulai_jabatan
 */
class Pegawai extends Model
{
    use HasFactory;

    private const GOLONGAN_ORDER = [
        'I/a' => 1,
        'I/b' => 2,
        'I/c' => 3,
        'I/d' => 4,
        'II/a' => 5,
        'II/b' => 6,
        'II/c' => 7,
        'II/d' => 8,
        'III/a' => 9,
        'III/b' => 10,
        'III/c' => 11,
        'III/d' => 12,
        'IV/a' => 13,
        'IV/b' => 14,
        'IV/c' => 15,
        'IV/d' => 16,
        'IV/e' => 17,
    ];

    protected $table = 'pegawai';
    protected $fillable = [
        'nip',
        'nama_lengkap',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'no_hp',
        'email',
        'unit_kerja',
        'pendidikan_terakhir',
        'golongan',
        'jabatan_fungsional_id',
        'tanggal_mulai_jabatan',
        'status_validasi',
        'catatan_penolakan',
        'email_status',
        'email_sent_at',
        'email_error',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_mulai_jabatan' => 'date',
        'email_sent_at' => 'datetime',
    ];

    /**
     * Get the jabatan that this pegawai belongs to
     */
    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(JabatanFungsional::class, 'jabatan_fungsional_id');
    }

    /**
     * Get the files associated with this pegawai
     */
    public function files(): HasMany
    {
        return $this->hasMany(PegawaiFile::class, 'pegawai_id');
    }

    /**
     * Get validation history records
     */
    public function validationHistories(): HasMany
    {
        return $this->hasMany(PegawaiValidationHistory::class, 'pegawai_id');
    }

    public function jabatanHistories(): HasMany
    {
        return $this->hasMany(PegawaiJabatanHistory::class, 'pegawai_id');
    }

    public function assessmentKompetensi(): HasMany
    {
        return $this->hasMany(AssessmentKompetensi::class, 'pegawai_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    /**
     * Get the chosen trainings by this employee
     */
    public function pilihanPelatihan(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            RekomendasiPelatihan::class,
            'pegawai_pilihan_pelatihan',
            'pegawai_id',
            'rekomendasi_pelatihan_id'
        )->withPivot('periode_tahun')->withTimestamps();
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_validasi) {
            'pending' => 'Menunggu Validasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Tidak Diketahui',
        };
    }

    public function getRetirementInfoAttribute(): ?array
    {
        $jenjang = $this->jabatan?->jenjangJabatan;

        if (!$jenjang || !$this->tanggal_lahir) {
            return null;
        }

        $tanggalPensiun = $this->tanggal_lahir->copy()->addYears($jenjang->usia_pensiun);
        $golonganSesuai = $this->isGolonganWithinRange(
            $this->golongan,
            $jenjang->golongan_min,
            $jenjang->golongan_max
        );

        return [
            'kategori' => $jenjang->kategori,
            'usia_pensiun' => $jenjang->usia_pensiun,
            'tahun_pensiun' => $tanggalPensiun->year,
            'tanggal_pensiun' => $tanggalPensiun,
            'golongan_min' => $jenjang->golongan_min,
            'golongan_max' => $jenjang->golongan_max,
            'rentang_golongan' => $jenjang->rentang_golongan,
            'golongan_sesuai' => $golonganSesuai,
            'peringatan_golongan' => $golonganSesuai
                ? null
                : 'Pangkat/golongan tidak umum untuk jenjang ini. Periksa kembali SK pegawai.',
        ];
    }


    /**
     * Approve this pegawai
     */
    public function approve(): void
    {
        $this->update([
            'status_validasi' => 'disetujui',
            'catatan_penolakan' => null,
        ]);
    }

    /**
     * Reject this pegawai
     */
    public function reject(string $reason): void
    {
        $this->update([
            'status_validasi' => 'ditolak',
            'catatan_penolakan' => $reason,
        ]);
    }

    private function isGolonganWithinRange(?string $golongan, string $min, string $max): bool
    {
        if (!$golongan || !isset(self::GOLONGAN_ORDER[$golongan])) {
            return false;
        }

        return self::GOLONGAN_ORDER[$golongan] >= self::GOLONGAN_ORDER[$min]
            && self::GOLONGAN_ORDER[$golongan] <= self::GOLONGAN_ORDER[$max];
    }
}
