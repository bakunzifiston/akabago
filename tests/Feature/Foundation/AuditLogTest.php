<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

final class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_rows_are_append_only(): void
    {
        $row = app(AuditLogger::class)->record('test.event');

        try {
            $row->update(['action' => 'tampered']);
            $this->fail('Updating an audit row must be impossible.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(LogicException::class);
        $row->delete();
    }

    public function test_secrets_are_stripped_from_recorded_changes_at_any_depth(): void
    {
        $row = app(AuditLogger::class)->record('test.event', changes: [
            'name' => 'kept',
            'password' => 'secret',
            'nested' => ['api_token' => 'x', 'ok' => 1, 'two_factor_recovery_codes' => 'y', 'pin' => '1234'],
            'remember_token' => 'z',
        ]);

        $this->assertSame(['name' => 'kept', 'nested' => ['ok' => 1]], $row->fresh()->changes);
    }

    public function test_the_ip_address_is_stored_only_as_a_keyed_hash(): void
    {
        $row = app(AuditLogger::class)->record('test.event');

        $this->assertNotNull($row->ip_hash);
        $this->assertSame(64, strlen($row->ip_hash));
        $this->assertStringNotContainsString('127.0.0.1', (string) json_encode($row->toArray()));
    }

    public function test_audit_rows_outlive_the_rows_they_describe(): void
    {
        // No foreign keys on purpose: deleting a user or school must never delete history.
        $foreignKeys = DB::select("select count(*) as n from information_schema.key_column_usage where table_schema = database() and table_name = 'audit_logs' and referenced_table_name is not null");
        $this->assertSame(0, (int) $foreignKeys[0]->n);
        $this->assertSame(0, AuditLog::query()->count());
    }
}
