<?php

namespace App\Support;

class PerencanaanSuksesiOptions
{
    public static function all(): array
    {
        return [
            '1' => [
                'kategori' => 'Pertama',
                'kondisi' => 'Pegawai rendah dalam kinerja maupun kompetensi.',
                'kegiatan' => 'Pemberian hukuman disiplin.',
            ],
            '2' => [
                'kategori' => 'Kedua',
                'kondisi' => 'Pegawai memiliki kinerja rendah dan kompetensi sedang.',
                'kegiatan' => 'Pemberian mentoring atau coaching, special project, training, dan self-learning.',
            ],
            '3' => [
                'kategori' => 'Ketiga',
                'kondisi' => 'Pegawai memiliki kinerja sedang dan kompetensi rendah.',
                'kegiatan' => 'Pemberian mentoring atau coaching, special project, training, dan workshop.',
            ],
            '4' => [
                'kategori' => 'Keempat',
                'kondisi' => 'Pegawai memiliki kinerja dan kompetensi sedang.',
                'kegiatan' => 'Pemberian mentoring atau coaching, special project, dan training.',
            ],
            '5' => [
                'kategori' => 'Kelima',
                'kondisi' => 'Pegawai memiliki kinerja tinggi dan kompetensi rendah.',
                'kegiatan' => 'Pemberian mentoring atau coaching dan rotasi penempatan pegawai.',
            ],
            '6' => [
                'kategori' => 'Keenam',
                'kondisi' => 'Pegawai memiliki kinerja tinggi dan potensi rendah.',
                'kegiatan' => 'Pemberian coaching.',
            ],
            '7' => [
                'kategori' => 'Ketujuh',
                'kondisi' => 'Pegawai dengan kinerja rata-rata dan kompetensi tinggi.',
                'kegiatan' => 'Pemberian extra coaching atau rotasi untuk pengayaan pengalaman teknis dan on the job training.',
            ],
            '8' => [
                'kategori' => 'Kedelapan',
                'kondisi' => 'Pegawai dengan kinerja tinggi dan kompetensi sedang.',
                'kegiatan' => 'Pendekatan pengembangan khusus pada potensi yang kurang melalui penugasan khusus yang menantang.',
            ],
            '9' => [
                'kategori' => 'Kesembilan',
                'kondisi' => 'Pegawai dengan kinerja dan kompetensi tinggi.',
                'kegiatan' => 'Memberikan kepercayaan melalui penugasan baru sesuai potensi yang tinggi, promosi, dan magang.',
            ],
        ];
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function find(?string $value): ?array
    {
        return self::all()[$value] ?? null;
    }
}
