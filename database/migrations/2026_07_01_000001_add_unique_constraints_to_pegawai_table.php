<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Deduplicate no_hp: append "-dupN" suffix to older duplicate records
        $duplicatePhones = DB::table('pegawai')
            ->selectRaw('no_hp, COUNT(*) as cnt')
            ->groupBy('no_hp')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('no_hp');

        foreach ($duplicatePhones as $phone) {
            $rows = DB::table('pegawai')
                ->where('no_hp', $phone)
                ->orderByDesc('id')
                ->get();

            // Keep the latest (first in desc order), suffix the rest
            foreach ($rows->skip(1)->values() as $index => $row) {
                DB::table('pegawai')
                    ->where('id', $row->id)
                    ->update(['no_hp' => $phone . '-dup' . ($index + 1)]);
            }
        }

        // Deduplicate email: append "-dupN" suffix to older duplicate records
        $duplicateEmails = DB::table('pegawai')
            ->selectRaw('email, COUNT(*) as cnt')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('email');

        foreach ($duplicateEmails as $email) {
            $rows = DB::table('pegawai')
                ->where('email', $email)
                ->orderByDesc('id')
                ->get();

            foreach ($rows->skip(1)->values() as $index => $row) {
                $parts = explode('@', $email);
                DB::table('pegawai')
                    ->where('id', $row->id)
                    ->update(['email' => $parts[0] . '+dup' . ($index + 1) . '@' . ($parts[1] ?? 'example.com')]);
            }
        }

        Schema::table('pegawai', function (Blueprint $table) {
            // NIP unique constraint already exists from initial migration
            $table->unique('no_hp');
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropUnique(['no_hp']);
            $table->dropUnique(['email']);
        });
    }
};
