<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\People\Models\ProvisionalEnrollment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class RetentionTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    /** @return Collection<int, ProvisionalEnrollment> */
    private function all(): Collection
    {
        return ProvisionalEnrollment::query()->withoutGlobalScopes()->get();
    }

    public function test_expired_invitations_are_closed_and_the_contact_is_erased(): void
    {
        $a = $this->makeSchool('A');
        [$old] = $this->invite($a['admin'], $a['assignedClass'], 'old@example.test');
        [$fresh] = $this->invite($a['admin'], $a['assignedClass'], 'fresh@example.test');
        $old->forceFill(['expires_at' => now()->subHour()])->save();

        $this->artisan('akabago:purge-provisional')->assertSuccessful();

        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame('[removed]', $old->fresh()->guardian_email);
        $this->assertSame('invited', $fresh->fresh()->status);
        $this->assertSame('fresh@example.test', $fresh->fresh()->guardian_email);
    }

    public function test_long_closed_rows_are_deleted_and_recent_ones_kept(): void
    {
        $a = $this->makeSchool('A');
        [$longClosed] = $this->invite($a['admin'], $a['assignedClass'], 'a@example.test');
        [$recentlyClosed] = $this->invite($a['admin'], $a['assignedClass'], 'b@example.test');
        $longClosed->forceFill(['status' => 'declined', 'closed_at' => now()->subDays(45)])->save();
        $recentlyClosed->forceFill(['status' => 'declined', 'closed_at' => now()->subDays(5)])->save();

        $this->artisan('akabago:purge-provisional')->assertSuccessful();

        $this->assertNull(ProvisionalEnrollment::query()->withoutGlobalScopes()->find($longClosed->id));
        $this->assertNotNull(ProvisionalEnrollment::query()->withoutGlobalScopes()->find($recentlyClosed->id));
    }

    public function test_the_purge_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains((string) $e->command, 'akabago:purge-provisional'));

        $this->assertCount(1, $events);
        $this->assertSame('30 2 * * *', $events->first()->expression);
    }

    public function test_no_open_invitation_survives_past_expiry_with_a_readable_contact(): void
    {
        $a = $this->makeSchool('A');
        [$row] = $this->invite($a['admin'], $a['assignedClass'], 'x@example.test');
        $row->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->artisan('akabago:purge-provisional');

        $this->assertSame(0, $this->all()->filter(fn ($r) => $r->guardian_email !== '[removed]' && $r->expires_at->isPast())->count());
    }
}
