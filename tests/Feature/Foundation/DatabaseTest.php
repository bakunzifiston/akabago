<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Proves the project runs on the standard engine: MySQL 8.4 LTS, never SQLite. */
final class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_on_mysql_8_4(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertStringStartsWith('8.4.', (string) DB::selectOne('select version() as v')->v);
    }

    public function test_the_connection_uses_utf8mb4_and_enforces_foreign_keys(): void
    {
        $this->assertSame('utf8mb4', config('database.connections.mysql.charset'));
        $this->assertSame(1, (int) DB::selectOne('select @@foreign_key_checks as f')->f);
        $this->assertSame('utf8mb4', DB::selectOne('select @@character_set_database as c')->c);
    }

    public function test_the_base_framework_tables_migrate_cleanly(): void
    {
        foreach (['sessions', 'cache', 'jobs', 'migrations'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
    }

    public function test_innodb_is_the_storage_engine(): void
    {
        $engine = DB::selectOne("select ENGINE as engine_name from information_schema.tables where table_schema = database() and table_name = 'sessions'")->engine_name ?? null;

        $this->assertSame('InnoDB', $engine);
    }
}
