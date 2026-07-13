<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    Illuminate\Support\Facades\Mail::raw('Ini adalah email percobaan dari Skripsi-M-Test.', function($message) {
        $message->to('abdurrafinurfakh07@gmail.com')->subject('Testing Email');
    });
    echo "Email sent successfully.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
