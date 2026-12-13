<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\DeleteLearner;
use App\Modules\People\Actions\WithdrawConsent;
use App\Modules\People\Livewire\ChildPage;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\PolicyDocument;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class GuardianRightsTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    /**
     * A child with consent records, as activation would leave it.
     *
     * @param  array<string, mixed>  $tenant
     * @return array{learner: Learner, guardian: User}
     */
    private function consentedChild(array $tenant, string $name = 'Kanyana'): array
    {
        $child = $this->makeChildInClass($tenant['assignedClass'], $name);
        foreach (ConsentPurpose::query()->get() as $purpose) {
            ConsentRecord::query()->create([
                'learner_id' => $child['learner']->id, 'user_id' => $child['guardian']->id, 'consent_purpose_id' => $purpose->id,
                'policy_document_id' => PolicyDocument::query()->firstOrFail()->id,
                'basis' => 'guardian_consent', 'status' => 'granted', 'granted_at' => now(),
            ]);
        }

        return $child;
    }

    public function test_withdrawing_consent_removes_the_child_from_school_view_immediately(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);

        app(WithdrawConsent::class)->handle($child['guardian'], $child['learner']);

        $this->assertSame('archived', $child['learner']->fresh()->status);
        $this->assertSame(0, ConsentRecord::query()->where('learner_id', $child['learner']->id)->where('status', 'granted')->count());
        $this->assertSame(0, LearnerEnrollment::query()->withoutGlobalScopes()->where('status', 'active')->count());
        $this->assertNotNull(ConsentRecord::query()->where('learner_id', $child['learner']->id)->firstOrFail()->withdrawn_at);

        $names = fn (User $u) => app(CurrentSchool::class)->runAs($a['school']->id, fn () => Learner::query()->visibleTo($u)->pluck('display_name')->all());
        $this->assertSame([], $names($a['admin']));
        $this->assertSame([], $names($a['teacher']));
        $this->assertSame(['Kanyana'], $names($child['guardian']), 'The guardian can still see and delete the profile.');
        $this->assertContains('learner.consent_withdrawn', AuditLog::query()->pluck('action')->all());
    }

    public function test_deleting_a_child_erases_the_profile_but_keeps_anonymous_proof_of_consent(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);
        $id = $child['learner']->id;

        app(DeleteLearner::class)->handle($child['guardian'], $child['learner']);

        $this->assertSame(0, Learner::query()->count());
        $this->assertSame(0, Guardianship::query()->count());
        $this->assertSame(0, LearnerEnrollment::query()->withoutGlobalScopes()->count());

        $proof = ConsentRecord::query()->get();
        $this->assertCount(2, $proof, 'Proof of what was agreed is kept.');
        $this->assertTrue($proof->every(fn (ConsentRecord $r) => $r->learner_id === null), 'But it no longer points at a child.');

        $entry = AuditLog::query()->where('action', 'learner.deleted')->firstOrFail();
        $this->assertSame($id, $entry->learner_id);
        $this->assertStringNotContainsString('Kanyana', json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_only_the_childs_guardian_can_withdraw_or_delete(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);
        $other = $this->consentedChild($a, 'Other child');

        foreach ([$a['admin'], $a['teacher'], $this->platformAdmin(), $other['guardian'], User::factory()->create()] as $intruder) {
            foreach ([WithdrawConsent::class, DeleteLearner::class] as $action) {
                try {
                    app($action)->handle($intruder, $child['learner']);
                    $this->fail("{$action} must be denied.");
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        $this->assertSame('active', $child['learner']->fresh()->status);
        $this->assertNotNull(Learner::query()->find($child['learner']->id));
    }

    public function test_the_childs_page_is_a_404_for_everyone_who_is_not_entitled(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);
        $other = $this->consentedChild($a, 'Other child');

        foreach ([$other['guardian'], $a['admin'], $a['teacher'], $this->platformAdmin(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/app/children/'.$child['learner']->public_id)->assertNotFound();
        }

        $this->actingAs($child['guardian'])->get('/app/children/'.$child['learner']->public_id)->assertOk()->assertSee('Kanyana');
    }

    public function test_the_page_lists_only_my_own_children(): void
    {
        $a = $this->makeSchool('A');
        $mine = $this->consentedChild($a, 'Mine');
        $this->consentedChild($a, 'Theirs');

        $this->actingAs($mine['guardian'])->get('/app/children')->assertOk()->assertSee('Mine')->assertDontSee('Theirs');
        $this->actingAs($a['admin'])->get('/app/children')->assertOk()->assertDontSee('Mine')->assertDontSee('Theirs');
    }

    public function test_deleting_through_the_page_needs_the_name_typed_exactly(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);

        Livewire::actingAs($child['guardian'])->test(ChildPage::class, ['learnerId' => $child['learner']->public_id])
            ->set('confirm_delete', 'wrong name')->call('delete')->assertHasErrors(['confirm_delete']);
        $this->assertSame(1, Learner::query()->count());

        Livewire::actingAs($child['guardian'])->test(ChildPage::class, ['learnerId' => $child['learner']->public_id])
            ->set('confirm_delete', 'Kanyana')->call('delete')->assertRedirect('/app/children');
        $this->assertSame(0, Learner::query()->count());
    }

    public function test_the_learner_id_on_the_page_cannot_be_swapped_for_someone_elses_child(): void
    {
        $a = $this->makeSchool('A');
        $mine = $this->consentedChild($a, 'Mine');
        $theirs = $this->consentedChild($a, 'Theirs');

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($mine['guardian'])->test(ChildPage::class, ['learnerId' => $mine['learner']->public_id])
            ->set('learnerId', $theirs['learner']->public_id);
    }

    public function test_withdrawing_through_the_page_updates_what_the_guardian_sees(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->consentedChild($a);

        Livewire::actingAs($child['guardian'])->test(ChildPage::class, ['learnerId' => $child['learner']->public_id])
            ->call('withdraw')->assertSee('Your agreement has been withdrawn')->assertSee('Archived');
    }
}
