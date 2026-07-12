<?php

namespace App\Support;

class PegawaiOptions
{
    public static function pendidikan(): array
    {
        return [
            'D3',
            'D4',
            'S1',
            'S2',
            'S3',
        ];
    }

    public static function golongan(): array
    {
        return [
            'I/a', 'I/b', 'I/c', 'I/d',
            'II/a', 'II/b', 'II/c', 'II/d',
            'III/a', 'III/b', 'III/c', 'III/d',
            'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e',
        ];
    }
}
