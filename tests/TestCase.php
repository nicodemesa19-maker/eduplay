<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Production Supabase host
     */
    private const PRODUCTION_DB_HOST = 'aws-1-ap-northeast-1.pooler.supabase.com';
    
    /**
     * Indicates if the default seeder should run before each test.
     */
    protected bool $seed = false;
    
    /**
     * Creates the application and ensures test database is used.
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        
        // Verify database connection is safe
        $this->guardAgainstUnsafeDatabase();

        return $app;
    }
    
    /**
     * Boot the testing helper traits.
     *
     * @return array<class-string, string>
     */
    protected function setUpTraits()
    {
        $uses = parent::setUpTraits();

        // Double-check database connection after traits are booted
        if (isset($uses[\Illuminate\Foundation\Testing\RefreshDatabase::class])) {
            $this->guardAgainstUnsafeDatabase();
        }

        return $uses;
    }
    
    /**
     * SAFETY CHECK: Ensure database usage is safe.
     * 
     * When using Supabase production database:
     * - RefreshDatabase trait MUST be active (wraps tests in transactions)
     * - Transactions auto-rollback after each test, keeping production data safe
     * 
     * @throws RuntimeException if unsafe configuration detected
     */
    protected function guardAgainstUnsafeDatabase(): void
    {
        $connection = config('database.default');
        $host = config("database.connections.{$connection}.host");
        $database = config("database.connections.{$connection}.database");
        
        // Check if we're using production Supabase
        $isProductionSupabase = ($host === self::PRODUCTION_DB_HOST);
        
        if ($isProductionSupabase) {
            // 🚨 CRITICAL SAFETY: DO NOT RUN TESTS ON PRODUCTION SUPABASE! 🚨
            throw new RuntimeException(
                "\n\n" .
                "╔═══════════════════════════════════════════════════════════════╗\n" .
                "║  🚨 CRITICAL ERROR: TESTS BLOCKED ON PRODUCTION DATABASE! 🚨  ║\n" .
                "╠═══════════════════════════════════════════════════════════════╣\n" .
                "║                                                               ║\n" .
                "║  Your tests are configured to use PRODUCTION Supabase!       ║\n" .
                "║  This has been wiping your data repeatedly.                  ║\n" .
                "║                                                               ║\n" .
                "║  Host: {$host}                                                ║\n" .
                "║  Database: {$database}                                        ║\n" .
                "║                                                               ║\n" .
                "║  TESTS ARE NOW BLOCKED TO PROTECT YOUR DATA!                 ║\n" .
                "║                                                               ║\n" .
                "║  To fix:                                                      ║\n" .
                "║  1. Update .env.testing to use a TEST database               ║\n" .
                "║  2. OR set SKIP_TEST_MIGRATIONS=true in phpunit.xml          ║\n" .
                "║  3. DO NOT use RefreshDatabase with production DB            ║\n" .
                "║                                                               ║\n" .
                "╚═══════════════════════════════════════════════════════════════╝\n" .
                "\n"
            );
        } else {
            echo "\n✅ Database safety check passed: {$connection} @ {$host}/{$database}\n";
        }
    }
}
