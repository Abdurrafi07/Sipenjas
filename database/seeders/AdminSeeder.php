<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sukabumi.gov.id'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('admin123456'),
                'role' => 'super_admin',
                'unit_kerja_id' => null,
                'email_verified_at' => now(),
            ]
        );

        User::whereIn('email', [
            'admin.setda@sukabumikab.go.id',
            'admin.diskominfo@sukabumikab.go.id',
            'admin.disdik@sukabumikab.go.id',
            'admin.dinkes@sukabumikab.go.id',
            'admin.dpu@sukabumikab.go.id',
            'admin.dinsos@sukabumikab.go.id',
            'admin.inspektorat@sukabumikab.go.id',
        ])->delete();

        User::updateOrCreate(
            ['email' => 'admin.bkpsdm@sukabumikab.go.id'],
            [
                'name' => 'Admin SDM BKPSDM',
                'password' => Hash::make('admin123456'),
                'role' => 'admin',
                'unit_kerja_id' => null,
                'email_verified_at' => now(),
            ]
        );
    }
}
