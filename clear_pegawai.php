<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$tables = DB::select('SHOW TABLES');
$tablesWithPegawaiId = [];

foreach ($tables as $table) {
    $tableName = (array)$table;
    $tableName = array_values($tableName)[0];
    if (Schema::hasColumn($tableName, 'pegawai_id')) {
        $tablesWithPegawaiId[] = $tableName;
    }
}

echo "Tables to truncate:\n";
print_r($tablesWithPegawaiId);

Schema::disableForeignKeyConstraints();
foreach ($tablesWithPegawaiId as $table) {
    DB::table($table)->truncate();
    echo 'Truncated ' . $table . "\n";
}
Schema::enableForeignKeyConstraints();
