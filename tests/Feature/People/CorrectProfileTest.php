<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\CorrectLearnerProfile;
use App\Modules\People\Actions\WithdrawConsent;
use App\Modules\People\Livewire\ChildPage;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** A guardian's right to correct their child's details, directly and without a request queue. */
final class CorrectProfileTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    /** @return array{birth_year: int|null, birth_month: int|null} */
    private function birth(Learner $learner): array
    {
        return ['birth_year' => $learner->birth_year, 'birth_month' => $learner->birth_month];
    }

    /** @return array{learner: Learner, guardian: User, tenant: array<string, mixed>} */
    private function child(): array
    {
        $tenant = $this->makeSchool('A');
        $child = $this->makeChildInClass($tenant['assignedClass'], 'Kanyna');

        return $child + ['tenant' => $tenant];
    }

    public function test_a_guardian_corrects_the_name_and_birth_month_through_the_page(): void
    {
        $c = $this->child();
        $year = (int) now()->format('Y') - 5;

        Livewire::actingAs($c['guardian'])->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])
            ->call('edit')
            ->assertSet('display_name', 'Kanyna')
            ->set('display_name', '  Kanyana ')
            ->set('birth_year', (string) $year)
            ->set('birth_month', '4')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editing', false)
            ->assertSee('Kanyana');

        $fresh = $c['learner']->fresh();
        $this->assertSame('Kanyana', $fresh->display_name, 'Whitespace is trimmed.');
        $this->assertSame($year, (int) $fresh->birth_year);
        $this->assertSame(4, (int) $fresh->birth_month);
    }

    public function test_school_staff_see_the_corrected_name_but_the_log_holds_no_names(): void
    {
        $c = $this->child();
        $changed = app(CorrectLearnerProfile::class)->handle($c['guardian'], $c['learner']->fresh(), ['display_name' => 'Kanyana'] + $this->birth($c['learner']->fresh()));

        $this->assertSame(['display_name'], $changed);

        $names = app(CurrentSchool::class)->runAs($c['tenant']['school']->id, fn () => Learner::query()->visibleTo($c['tenant']['teacher'])->pluck('display_name')->all());
        $this->assertSame(['Kanyana'], $names);

        $entry = AuditLog::query()->where('action', 'learner.profile_corrected')->firstOrFail();
        $this->assertSame(['fields' => ['display_name']], $entry->changes);
        $this->assertSame($c['learner']->id, $entry->learner_id);
        $this->assertStringNotContainsString('Kanyan', json_encode($entry->toArray(), JSON_THROW_ON_ERROR), 'No old or new name in the audit log.');
    }

    public function test_saving_without_a_change_writes_nothing(): void
    {
        $c = $this->child();

        $this->assertSame([], app(CorrectLearnerProfile::class)->handle($c['guardian'], $c['learner']->fresh(), ['display_name' => 'Kanyna'] + $this->birth($c['learner']->fresh())));
        $this->assertSame(0, AuditLog::query()->where('action', 'learner.profile_corrected')->count());
    }

    public function test_invalid_details_are_refused(): void
    {
        $c = $this->child();
        $action = app(CorrectLearnerProfile::class);
        $year = (int) now()->format('Y');

        foreach ([
            ['display_name' => ''],
            ['display_name' => str_repeat('x', 101)],
            ['display_name' => 'Ok', 'birth_year' => (string) ($year - 30), 'birth_month' => '1'],
            ['display_name' => 'Ok', 'birth_year' => (string) ($year + 1), 'birth_month' => '1'],
            ['display_name' => 'Ok', 'birth_year' => (string) $year, 'birth_month' => '13'],
            ['display_name' => 'Ok', 'birth_year' => (string) $year],
        ] as $input) {
            try {
                $action->handle($c['guardian'], $c['learner'], $input);
                $this->fail('Accepted: '.json_encode($input));
            } catch (ValidationException) {
                $this->assertSame('Kanyna', $c['learner']->fresh()->display_name);
            }
        }
    }

    public function test_nobody_else_can_correct_the_profile(): void
    {
        $c = $this->child();
        $other = $this->makeSchool('B');
        $stranger = $this->makeChildInClass($other['assignedClass'], 'Other')['guardian'];
        $action = app(CorrectLearnerProfile::class);

        foreach ([$c['tenant']['teacher'], $c['tenant']['admin'], $stranger] as $user) {
            try {
                $action->handle($user, $c['learner'], ['display_name' => 'Hacked']);
                $this->fail('Allowed '.$user->email);
            } catch (AuthorizationException) {
                $this->assertSame('Kanyna', $c['learner']->fresh()->display_name);
            }
        }

        Livewire::actingAs($c['tenant']['teacher'])->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
    }

    public function test_a_guardian_without_permission_to_manage_the_profile_cannot_correct_it(): void
    {
        $c = $this->child();
        Guardianship::query()->where('learner_id', $c['learner']->id)->update(['can_manage_profile' => false]);

        $this->expectException(AuthorizationException::class);
        app(CorrectLearnerProfile::class)->handle($c['guardian'], $c['learner'], ['display_name' => 'Nope']);
    }

    public function test_an_archived_profile_cannot_be_edited(): void
    {
        $c = $this->child();
        app(WithdrawConsent::class)->handle($c['guardian'], $c['learner']);

        $this->expectException(AuthorizationException::class);
        app(CorrectLearnerProfile::class)->handle($c['guardian'], $c['learner']->fresh(), ['display_name' => 'Late']);
    }
}
