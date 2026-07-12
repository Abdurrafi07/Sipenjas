<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
$tables = DB::select('SHOW TABLES');
foreach($tables as $t) {
    $tableName = array_values((array)$t)[0];
    echo "TABLE: " . $tableName . "\n";
    $columns = Schema::getColumnListing($tableName);
    foreach($columns as $col) {
        $type = Schema::getColumnType($tableName, $col);
        echo "  - " . $col . " (" . $type . ")\n";
    }
}
