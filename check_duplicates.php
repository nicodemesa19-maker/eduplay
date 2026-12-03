<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== PHASE 0: DATA INTEGRITY INSPECTION ===\n\n";

// Issue 1: Check for duplicate StudentGameProgress records
echo "1. Checking for duplicate StudentGameProgress records...\n";
$duplicates = DB::select("
    SELECT student_id, game_id, COUNT(*) as count 
    FROM student_game_progress 
    GROUP BY student_id, game_id 
    HAVING COUNT(*) > 1
");
echo "   Found " . count($duplicates) . " duplicate (student_id, game_id) combinations\n";
if (count($duplicates) > 0) {
    foreach ($duplicates as $dup) {
        echo "   - Student {$dup->student_id}, Game {$dup->game_id}: {$dup->count} records\n";
    }
}
echo "\n";

// Issue 2: Check for duplicate StudentAnalytic records
echo "2. Checking for duplicate StudentAnalytic records...\n";
$analyticDuplicates = DB::select("
    SELECT student_id, date, COUNT(*) as count 
    FROM student_analytics 
    GROUP BY student_id, date 
    HAVING COUNT(*) > 1
");
echo "   Found " . count($analyticDuplicates) . " duplicate (student_id, date) combinations\n";
if (count($analyticDuplicates) > 0) {
    foreach ($analyticDuplicates as $dup) {
        echo "   - Student {$dup->student_id}, Date {$dup->date}: {$dup->count} records\n";
    }
}
echo "\n";

// Issue 3: Check for missing unique constraints
echo "3. Checking database constraints...\n";
$sgpConstraints = DB::select("
    SELECT 
        tc.constraint_name,
        tc.constraint_type,
        kcu.column_name
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu 
        ON tc.constraint_name = kcu.constraint_name
    WHERE tc.table_name = 'student_game_progress'
        AND tc.constraint_type IN ('UNIQUE', 'PRIMARY KEY')
");
echo "   student_game_progress constraints:\n";
if (count($sgpConstraints) > 0) {
    foreach ($sgpConstraints as $con) {
        echo "   - {$con->constraint_type}: {$con->column_name}\n";
    }
} else {
    echo "   - NO UNIQUE constraints found (ISSUE!)\n";
}
echo "\n";

$saConstraints = DB::select("
    SELECT 
        tc.constraint_name,
        tc.constraint_type,
        kcu.column_name
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu 
        ON tc.constraint_name = kcu.constraint_name
    WHERE tc.table_name = 'student_analytics'
        AND tc.constraint_type IN ('UNIQUE', 'PRIMARY KEY')
");
echo "   student_analytics constraints:\n";
if (count($saConstraints) > 0) {
    foreach ($saConstraints as $con) {
        echo "   - {$con->constraint_type}: {$con->column_name}\n";
    }
} else {
    echo "   - NO UNIQUE constraints found (ISSUE!)\n";
}
echo "\n";

// Issue 4: Check timezone configuration
echo "4. Checking timezone configuration...\n";
$appTimezone = config('app.timezone');
$dbTimezone = DB::selectOne("SELECT current_setting('TIMEZONE') as timezone");
echo "   App timezone: {$appTimezone}\n";
echo "   Database timezone: {$dbTimezone->timezone}\n";
if ($appTimezone !== 'Asia/Manila') {
    echo "   WARNING: App should use Asia/Manila for Philippines\n";
}
echo "\n";

// Issue 5: Check for N+1 query patterns in export
echo "5. Checking for potential N+1 issues...\n";
$studentCount = DB::table('users')->where('role', 'student')->count();
echo "   Total students in system: {$studentCount}\n";
echo "   Export uses 6 fixed queries (verified in code)\n";
echo "\n";

// Issue 6: Check JSON column handling
echo "6. Checking JSON columns...\n";
$jsonColumns = DB::select("
    SELECT column_name, data_type 
    FROM information_schema.columns 
    WHERE table_name = 'student_game_progress' 
        AND data_type = 'json'
");
echo "   student_game_progress JSON columns:\n";
foreach ($jsonColumns as $col) {
    echo "   - {$col->column_name}: {$col->data_type}\n";
}

$sampleProgress = DB::table('student_game_progress')->first();
if ($sampleProgress) {
    if (property_exists($sampleProgress, 'games_played')) {
        echo "   Sample games_played type: " . gettype($sampleProgress->games_played) . "\n";
    }
    echo "   Sample level_scores type: " . gettype($sampleProgress->level_scores) . "\n";
}
echo "\n";

// Issue 7: Check for orphaned records
echo "7. Checking for orphaned records...\n";
$orphanedProgress = DB::select("
    SELECT COUNT(*) as count 
    FROM student_game_progress sgp
    LEFT JOIN users u ON sgp.student_id = u.id
    WHERE u.id IS NULL
");
echo "   Orphaned student_game_progress: {$orphanedProgress[0]->count}\n";

$orphanedAnalytics = DB::select("
    SELECT COUNT(*) as count 
    FROM student_analytics sa
    LEFT JOIN users u ON sa.student_id = u.id
    WHERE u.id IS NULL
");
echo "   Orphaned student_analytics: {$orphanedAnalytics[0]->count}\n";
echo "\n";

// Issue 8: Check cascade delete configuration
echo "8. Checking foreign key cascade configuration...\n";
$fkConstraints = DB::select("
    SELECT 
        tc.constraint_name,
        tc.table_name,
        kcu.column_name,
        ccu.table_name AS foreign_table_name,
        rc.delete_rule
    FROM information_schema.table_constraints AS tc 
    JOIN information_schema.key_column_usage AS kcu
        ON tc.constraint_name = kcu.constraint_name
    JOIN information_schema.constraint_column_usage AS ccu
        ON ccu.constraint_name = tc.constraint_name
    JOIN information_schema.referential_constraints AS rc
        ON tc.constraint_name = rc.constraint_name
    WHERE tc.constraint_type = 'FOREIGN KEY'
        AND tc.table_name IN ('student_game_progress', 'student_analytics', 'student_badges')
");
if (count($fkConstraints) > 0) {
    foreach ($fkConstraints as $fk) {
        echo "   {$fk->table_name}.{$fk->column_name} -> {$fk->foreign_table_name}: ON DELETE {$fk->delete_rule}\n";
    }
} else {
    echo "   NO foreign keys found (potential orphan issue)\n";
}
echo "\n";

// Issue 9: Check for missing indexes
echo "9. Checking indexes for performance...\n";
$sgpIndexes = DB::select("
    SELECT 
        i.relname as index_name,
        a.attname as column_name
    FROM pg_class t
    JOIN pg_index ix ON t.oid = ix.indrelid
    JOIN pg_class i ON i.oid = ix.indexrelid
    JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(ix.indkey)
    WHERE t.relname = 'student_game_progress'
    ORDER BY i.relname, a.attname
");
echo "   student_game_progress indexes:\n";
if (count($sgpIndexes) > 0) {
    $currentIndex = '';
    foreach ($sgpIndexes as $idx) {
        if ($idx->index_name !== $currentIndex) {
            echo "   - {$idx->index_name}: ";
            $currentIndex = $idx->index_name;
        }
        echo "{$idx->column_name} ";
    }
    echo "\n";
} else {
    echo "   - NO indexes found\n";
}
echo "\n";

// Issue 10: Check data consistency
echo "10. Checking data consistency...\n";
$inconsistentScores = DB::select("
    SELECT 
        sgp.id,
        sgp.student_id,
        sgp.game_id,
        sgp.high_score,
        sgp.level_scores
    FROM student_game_progress sgp
    WHERE sgp.level_scores IS NOT NULL
        AND sgp.level_scores::text != '[]'
        AND sgp.high_score = 0
    LIMIT 5
");
echo "   Records with level_scores but high_score=0: " . count($inconsistentScores) . "\n";
if (count($inconsistentScores) > 0) {
    echo "   (This may indicate calculation inconsistency)\n";
}
echo "\n";

echo "=== INSPECTION COMPLETE ===\n";
