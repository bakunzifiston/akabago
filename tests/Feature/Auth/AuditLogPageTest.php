<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Portal\Livewire\AuditLogPage;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** The audit trail viewer: platform staff only, read-only, filterable, and itself audited. */
final class AuditLogPageTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    /** @param  array<string, mixed>  $changes */
    private function log(string $action, ?User $actor = null, ?int $schoolId = null, ?int $learnerId = null, array $changes = [], ?string $at = null): AuditLog
    {
        $entry = app(AuditLogger::class)->record($action, actorUserId: $actor?->id, schoolId: $schoolId, learnerId: $learnerId, changes: $changes);

        if ($at !== null) {
            // The model forbids updates (that is the point), so a dated row is inserted directly.
            AuditLog::query()->whereKey($entry->id)->getQuery()->update(['occurred_at' => $at]);
        }

        return $entry;
    }

    public function test_only_platform_administrators_can_open_it(): void
    {
        $a = $this->makeSchool('A');

        foreach ([$a['admin'], $a['teacher'], $this->platformAdmin(PlatformRole::ContentAdmin), User::factory()->create()] as $user) {
            Livewire::actingAs($user)->test(AuditLogPage::class)->assertForbidden();
        }

        $this->actingAs($a['admin'])->get('/app/audit')->assertForbidden();
        $this->actingAs($this->platformAdmin())->get('/app/audit')->assertOk()->assertSee('Audit log');
        $this->actingAs($this->platformAdmin(PlatformRole::SuperAdmin))->get('/app/audit')->assertOk();
    }

    public function test_opening_the_page_is_itself_recorded(): void
    {
        $admin = $this->platformAdmin();

        Livewire::actingAs($admin)->test(AuditLogPage::class);

        $entry = AuditLog::query()->where('action', 'audit.viewed')->firstOrFail();
        $this->assertSame($admin->id, $entry->actor_user_id);
        $this->assertSame('platform', $entry->actor_role);
    }

    public function test_it_lists_newest_first_with_actor_names_and_filters(): void
    {
        $admin = $this->platformAdmin();
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $this->log('class.created', $a['admin'], $a['school']->id);
        $this->log('class.updated', $b['admin'], $b['school']->id, 77, ['k' => 'v']);
        $this->log('auth.login', $a['teacher'], null, null, [], '2026-01-05 10:00:00');

        $page = Livewire::actingAs($admin)->test(AuditLogPage::class)
            ->assertSee('Admin A')->assertSee('School A')->assertSee('#77');
        $this->assertSame(['audit.viewed', 'auth.login', 'class.updated', 'class.created'], $this->shown($page), 'Newest entry first (by id, which grows with time).');

        $this->assertSame(['class.updated'], $this->shown($page->set('action', 'class.updated')));
        $this->assertSame(['class.created'], $this->shown($page->set('action', '')->set('school', (string) $a['school']->id)));
        $this->assertSame(['auth.login'], $this->shown($page->set('school', '')->set('actor', 'Teacher A')));
        $this->assertSame(['class.updated'], $this->shown($page->set('actor', '')->set('learner', '77')));
        $this->assertSame(['auth.login'], $this->shown($page->set('learner', '')->set('from', '2026-01-01')->set('to', '2026-01-10')));
        $this->assertSame([], $this->shown($page->set('from', '2027-01-01')->set('to', '')));
        $this->assertCount(4, $this->shown($page->call('clear')));
    }

    /**
     * The actions in the rows currently listed (not the filter dropdown).
     *
     * @param  Testable<Component>  $page
     * @return list<string>
     */
    private function shown(Testable $page): array
    {
        return array_values($page->viewData('rows')->pluck('action')->all());
    }

    public function test_bad_filter_values_are_ignored_not_executed(): void
    {
        $admin = $this->platformAdmin();
        $this->log('class.created');

        Livewire::actingAs($admin)->test(AuditLogPage::class)
            ->set('school', '1 OR 1=1')->set('learner', "x'; DROP TABLE audit_logs;--")->set('from', 'not-a-date')->set('to', '2026-13-45')
            ->set('actor', "%' OR '1'='1")
            ->assertOk();

        $this->assertTrue(AuditLog::query()->where('action', 'class.created')->exists());
    }

    public function test_entries_are_printed_escaped_and_the_log_cannot_be_changed_from_here(): void
    {
        $admin = $this->platformAdmin();
        $this->log('x.test', null, null, null, ['note' => '<script>alert(1)</script>']);

        $html = Livewire::actingAs($admin)->test(AuditLogPage::class)->html();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        $entry = AuditLog::query()->where('action', 'x.test')->firstOrFail();
        $this->expectException(\LogicException::class);
        $entry->delete();
    }

    public function test_it_paginates(): void
    {
        $admin = $this->platformAdmin();
        foreach (range(1, 55) as $i) {
            $this->log('bulk.entry');
        }

        $page = Livewire::actingAs($admin)->test(AuditLogPage::class);
        $this->assertCount(50, $page->viewData('rows')->items());
        $this->assertGreaterThanOrEqual(55, $page->viewData('rows')->total());
    }
}
