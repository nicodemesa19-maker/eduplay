<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;

// Delete students created by teacher ID 3 (Nick De Mesa)
$deletedCount = User::where('created_by_teacher_id', 3)->delete();

echo "Deleted {$deletedCount} students\n";
echo "Ready to re-seed!\n";
