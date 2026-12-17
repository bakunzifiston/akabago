<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\AcceptCaregiverInvitation;
use App\Modules\People\Actions\CorrectLearnerProfile;
use App\Modules\People\Actions\DeleteLearner;
use App\Modules\People\Actions\InviteCaregiver;
use App\Modules\People\Actions\ManageCaregivers;
use App\Modules\People\Actions\WithdrawConsent;
use App\Modules\People\Livewire\AcceptCaregiverInvitationPage;
use App\Modules\People\Livewire\CaregiversPanel;
use App\Modules\People\Livewire\ChildPage;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\NoticeAcknowledgement;
use App\Modules\People\Models\PolicyDocument;
use App\Modules\People\Notifications\CaregiverInvitationMail;
use App\Modules\Portal\Services\ChildDataExport;
use App\Support\Audit\AuditLog;
use App\Support\Notifications\InAppNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Other adults: limited access, the link is not enough, and the primary guardian stays in charge. */
final class CaregiversTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
        Notification::fake();
    }

    /** @return array{learner: Learner, guardian: User, tenant: array<string, mixed>} */
    private function child(): array
    {
        $tenant = $this->makeSchool('A');
        $child = $this->makeChildInClass($tenant['assignedClass'], 'Kanyana');
        // The test helper names guardians after their child; real adults are not, and the point of these tests is that the child's name stays out.
        $child['guardian']->forceFill(['name' => 'Aline Uwase'])->save();
        foreach (ConsentPurpose::query()->get() as $purpose) {
            ConsentRecord::query()->create([
                'learner_id' => $child['learner']->id, 'user_id' => $child['guardian']->id, 'consent_purpose_id' => $purpose->id,
                'policy_document_id' => PolicyDocument::query()->firstOrFail()->id, 'basis' => 'guardian_consent', 'status' => 'granted', 'granted_at' => now(),
            ]);
        }

        return $child + ['tenant' => $tenant];
    }

    /**
     * @param  array{learner: Learner, guardian: User, tenant: array<string, mixed>}  $child
     * @return array{0: CaregiverInvitation, 1: string} invitation and the secret from the email link
     */
    private function invite(array $child, string $email = 'aunt@example.test'): array
    {
        $invitation = app(InviteCaregiver::class)->handle($child['guardian'], $child['learner'], $email, 'grandparent');
        $url = '';
        Notification::assertSentOnDemand(CaregiverInvitationMail::class, function (CaregiverInvitationMail $n, array $channels, object $notifiable) use (&$url): bool {
            $url = (string) $n->toMail($notifiable)->actionUrl;

            return true;
        });

        return [$invitation, basename($url)];
    }

    /** @param  array{learner: Learner, guardian: User, tenant: array<string, mixed>}  $child */
    private function accepted(array $child, string $email = 'aunt@example.test'): User
    {
        [, $token] = $this->invite($child, $email);
        $aunt = User::factory()->create(['email' => $email]);
        app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true);

        return $aunt;
    }

    public function test_the_email_names_the_inviter_not_the_child_and_the_address_is_stored_encrypted(): void
    {
        $c = $this->child();
        [$invitation, $token] = $this->invite($c);

        Notification::assertSentOnDemand(CaregiverInvitationMail::class, function (CaregiverInvitationMail $n, array $channels, object $notifiable) use ($c): bool {
            $mail = (string) $n->toMail($notifiable)->render();

            return str_contains($mail, $c['guardian']->name) && ! str_contains($mail, 'Kanyana');
        });
        $this->assertSame(64, strlen($token));
        $this->assertStringNotContainsString('aunt@example.test', (string) DB::table('caregiver_invitations')->value('email'));
        $this->assertStringNotContainsString($token, json_encode(DB::table('caregiver_invitations')->get(), JSON_THROW_ON_ERROR), 'Only a hash of the link secret is stored.');
        $this->assertSame('aunt@example.test', $invitation->fresh()->email);
    }

    public function test_an_accepted_caregiver_gets_limited_access_and_the_address_is_erased(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);

        $g = Guardianship::query()->where('learner_id', $c['learner']->id)->where('user_id', $aunt->id)->firstOrFail();
        $this->assertSame([false, true, false, false, false], [$g->is_primary, $g->can_view_progress, $g->can_manage_profile, $g->can_consent, $g->can_manage_caregivers]);

        $invitation = CaregiverInvitation::query()->firstOrFail();
        $this->assertSame(['accepted', '[removed]'], [$invitation->status, $invitation->email]);

        // sees the child
        Livewire::actingAs($aunt)->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertOk()->assertSee('Kanyana');
        // ...but none of the guardian-only things
        $this->assertTrue($aunt->can('view', $c['learner']));
        foreach (['withdrawConsent', 'delete', 'correctProfile', 'manageCaregivers'] as $ability) {
            $this->assertFalse($aunt->can($ability, $c['learner']), "caregiver must not be able to {$ability}");
        }
        foreach ([
            fn () => app(WithdrawConsent::class)->handle($aunt, $c['learner']),
            fn () => app(DeleteLearner::class)->handle($aunt, $c['learner']),
            fn () => app(CorrectLearnerProfile::class)->handle($aunt, $c['learner'], ['display_name' => 'Hacked']),
            fn () => app(InviteCaregiver::class)->handle($aunt, $c['learner'], 'x@example.test', 'other'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('A caregiver must be refused.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('Kanyana', $c['learner']->fresh()->display_name);

        $this->expectException(ModelNotFoundException::class);
        app(ChildDataExport::class)->build($aunt, $c['learner']->public_id);
    }

    public function test_the_caregiver_does_not_see_consent_records_and_the_primary_does(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);

        Livewire::actingAs($aunt)->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertDontSee('What you agreed to')->assertDontSee('Download everything');
        Livewire::actingAs($c['guardian'])->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertSee('What you agreed to');
    }

    public function test_a_forwarded_link_does_not_work_for_a_different_account(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c);
        $stranger = User::factory()->create(['email' => 'stranger@example.test']);

        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($stranger, $token, true), ValidationException::class);
        $this->assertSame(0, Guardianship::query()->where('user_id', $stranger->id)->count());
        $this->assertSame('invited', CaregiverInvitation::query()->firstOrFail()->status, 'The invitation stays open for the right person.');

        Livewire::actingAs($stranger)->test(AcceptCaregiverInvitationPage::class, ['token' => $token])->assertSee('sent to a different email address');
    }

    public function test_the_invitation_page_never_shows_the_childs_name_and_a_new_person_can_create_an_account(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c, 'newperson@example.test');

        Livewire::test(AcceptCaregiverInvitationPage::class, ['token' => $token])
            ->assertSee($c['guardian']->name)->assertDontSee('Kanyana')->assertSee('will not be able to')
            ->assertSee('Other adults you authorise')
            ->set('name', 'New Person')->set('password', 'a-strong-password-123')->set('password_confirmation', 'a-strong-password-123')->call('createAccount')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'newperson@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        Livewire::actingAs($user)->test(AcceptCaregiverInvitationPage::class, ['token' => $token])->set('acknowledge', true)->call('accept')->assertRedirect(route('people.child', $c['learner']->public_id));
        $this->assertSame(2, Guardianship::query()->where('learner_id', $c['learner']->id)->where('status', 'active')->count());
    }

    public function test_bad_expired_used_and_declined_links_are_all_just_invalid(): void
    {
        $c = $this->child();
        [$invitation, $token] = $this->invite($c);
        $aunt = User::factory()->create(['email' => 'aunt@example.test']);

        foreach (['', 'short', str_repeat('a', 64), str_repeat('a', 200)] as $bad) {
            $this->assertNull(AcceptCaregiverInvitation::find($bad));
        }

        $invitation->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true), ValidationException::class);
        $invitation->forceFill(['expires_at' => now()->addDay()])->save();

        app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true);
        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true), ValidationException::class);

        [, $second] = $this->invite($c, 'uncle@example.test');
        Livewire::test(AcceptCaregiverInvitationPage::class, ['token' => $second])->call('decline')->assertSee('Invitation removed');
        $this->assertNull(AcceptCaregiverInvitation::find($second));
    }

    public function test_limits_duplicates_and_own_address(): void
    {
        $c = $this->child();
        $action = app(InviteCaregiver::class);

        $this->refuses(fn () => $action->handle($c['guardian'], $c['learner'], $c['guardian']->email, 'other'), ValidationException::class);
        $this->refuses(fn () => $action->handle($c['guardian'], $c['learner'], 'not-an-email', 'other'), ValidationException::class);
        $this->refuses(fn () => $action->handle($c['guardian'], $c['learner'], 'ok@example.test', 'cousin'), ValidationException::class);

        $aunt = $this->accepted($c);
        $this->refuses(fn () => $action->handle($c['guardian'], $c['learner'], $aunt->email, 'other'), ValidationException::class);

        foreach (range(1, 3) as $i) {
            $action->handle($c['guardian'], $c['learner'], "p{$i}@example.test", 'other');
        }
        $this->assertSame(5, CaregiverInvitation::MAX_ADULTS_PER_CHILD);
        $this->refuses(fn () => $action->handle($c['guardian'], $c['learner'], 'p4@example.test', 'other'), ValidationException::class, 'primary + aunt + 3 open = 5 = the limit');
    }

    public function test_inviting_the_same_address_again_replaces_the_old_invitation(): void
    {
        $c = $this->child();
        [, $first] = $this->invite($c);
        [, $second] = $this->invite($c);

        $this->assertNull(AcceptCaregiverInvitation::find($first));
        $this->assertNotNull(AcceptCaregiverInvitation::find($second));
        $this->assertSame(1, CaregiverInvitation::query()->where('status', 'invited')->count());
    }

    public function test_removing_a_caregiver_ends_access_at_once_and_the_primary_cannot_be_removed(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);
        $g = Guardianship::query()->where('user_id', $aunt->id)->firstOrFail();
        $primary = Guardianship::query()->where('user_id', $c['guardian']->id)->firstOrFail();

        $this->refuses(fn () => app(ManageCaregivers::class)->remove($aunt, $c['learner'], $primary->id), AuthorizationException::class);
        $this->refuses(fn () => app(ManageCaregivers::class)->remove($c['guardian'], $c['learner'], $primary->id), AuthorizationException::class);

        app(ManageCaregivers::class)->remove($c['guardian'], $c['learner'], $g->id);

        $this->assertSame('revoked', $g->fresh()->status);
        Livewire::actingAs($aunt)->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
        $this->assertFalse(Learner::query()->visibleTo($aunt)->whereKey($c['learner']->id)->exists());
        $this->assertContains('caregiver.removed', AuditLog::query()->pluck('action')->all());
    }

    public function test_a_caregiver_can_leave_by_themselves_but_a_primary_cannot(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);

        $this->refuses(fn () => app(ManageCaregivers::class)->leave($c['guardian'], $c['learner']), AuthorizationException::class);
        Livewire::actingAs($aunt)->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])->call('leave')->assertRedirect(route('people.children'));

        $this->assertSame('revoked', Guardianship::query()->where('user_id', $aunt->id)->firstOrFail()->status);
        $this->assertContains('caregiver.left', AuditLog::query()->pluck('action')->all());
    }

    public function test_a_removed_caregiver_can_be_invited_again(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);
        $g = Guardianship::query()->where('user_id', $aunt->id)->firstOrFail();
        app(ManageCaregivers::class)->remove($c['guardian'], $c['learner'], $g->id);

        [, $token] = $this->invite($c, $aunt->email);
        app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true);

        $this->assertSame('active', $g->fresh()->status);
        $this->assertFalse($g->fresh()->can_consent, 'Re-joining never restores more than the limited access.');
    }

    public function test_cancelling_an_invitation_and_the_panel_for_helpers_and_outsiders(): void
    {
        $c = $this->child();
        [$invitation, $token] = $this->invite($c);

        Livewire::actingAs($c['guardian'])->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])
            ->assertSee('a***@example.test')->assertDontSee('aunt@example.test')
            ->call('cancelInvitation', $invitation->public_id)->assertSee('Invitation cancelled.');
        $this->assertNull(AcceptCaregiverInvitation::find($token));

        $aunt = $this->accepted($c, 'aunt2@example.test');
        Livewire::actingAs($aunt)->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])
            ->assertSee('adults can see this profile')->assertDontSee('Send invitation');

        $other = $this->makeSchool('B');
        $stranger = $this->makeChildInClass($other['assignedClass'], 'Other')['guardian'];
        Livewire::actingAs($stranger)->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
        Livewire::actingAs($c['tenant']['teacher'])->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
    }

    public function test_an_archived_profile_cannot_get_new_caregivers_and_deleting_removes_invitations(): void
    {
        $c = $this->child();
        $this->invite($c);
        app(DeleteLearner::class)->handle($c['guardian'], $c['learner']);
        $this->assertSame(0, CaregiverInvitation::query()->count(), 'Deleting the child deletes pending invitations (and their addresses).');

        $d = $this->child();
        app(WithdrawConsent::class)->handle($d['guardian'], $d['learner']);
        $this->refuses(fn () => app(InviteCaregiver::class)->handle($d['guardian'], $d['learner']->fresh(), 'x@example.test', 'other'), AuthorizationException::class);
    }

    public function test_acceptance_notifies_the_primary_without_naming_the_child_and_the_audit_log_holds_no_addresses(): void
    {
        $c = $this->child();
        $this->accepted($c);

        Notification::assertSentTo($c['guardian'], InAppNotification::class, function (InAppNotification $n) use ($c): bool {
            $data = $n->toDatabase($c['guardian']);

            return $data['kind'] === 'guardian.caregiver_accepted' && ! str_contains(json_encode($data, JSON_THROW_ON_ERROR), 'Kanyana');
        });

        $log = json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('aunt@example.test', $log);
        $this->assertStringNotContainsString('Kanyana', $log);
        $this->assertEqualsCanonicalizing(['caregiver.invited', 'caregiver.accepted'], array_values(array_intersect(AuditLog::query()->pluck('action')->all(), ['caregiver.invited', 'caregiver.accepted'])));
    }

    public function test_the_notice_must_be_shown_and_acknowledged_before_any_access_exists(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c);
        $aunt = User::factory()->create(['email' => 'aunt@example.test']);

        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token), ValidationException::class, 'no acknowledgement, no access');
        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token, false), ValidationException::class);
        $this->assertSame(0, Guardianship::query()->where('user_id', $aunt->id)->count());

        Livewire::actingAs($aunt)->test(AcceptCaregiverInvitationPage::class, ['token' => $token])->call('accept')->assertHasErrors('acknowledge');
        $this->assertSame(0, Guardianship::query()->where('user_id', $aunt->id)->count());

        app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true);

        $ack = NoticeAcknowledgement::query()->where('user_id', $aunt->id)->firstOrFail();
        $this->assertSame($c['learner']->id, $ack->learner_id);
        $this->assertSame(PolicyDocument::query()->where('type', 'privacy_notice')->where('locale', 'en')->whereNull('retired_at')->value('id'), $ack->policy_document_id);
    }

    public function test_the_page_shows_the_notice_with_the_caregiver_section_to_a_signed_out_visitor_and_an_acknowledgement_box_when_signed_in(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c, 'newperson@example.test');

        Livewire::test(AcceptCaregiverInvitationPage::class, ['token' => $token])
            ->assertSee('Other adults you authorise')->assertSee('paused until AkabaGO staff have reviewed')->assertDontSee('I have read the privacy notice');

        $new = User::factory()->create(['email' => 'newperson@example.test']);
        Livewire::actingAs($new)->test(AcceptCaregiverInvitationPage::class, ['token' => $token])->assertSee('I have read the privacy notice');
    }

    public function test_no_usable_notice_means_no_access(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c);
        PolicyDocument::query()->update(['retired_at' => now()]);
        $aunt = User::factory()->create(['email' => 'aunt@example.test']);

        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true), ValidationException::class);
        $this->assertSame(0, Guardianship::query()->where('user_id', $aunt->id)->count());
    }

    public function test_when_the_primary_guardian_is_suspended_all_caregiver_access_pauses_and_nothing_is_transferred(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);
        $uncle = $this->accepted($c, 'uncle@example.test');
        $before = Guardianship::query()->where('learner_id', $c['learner']->id)->orderBy('id')->get(['user_id', 'is_primary', 'can_consent', 'can_manage_profile', 'can_manage_caregivers'])->toArray();

        $c['guardian']->forceFill(['status' => 'suspended'])->save();

        foreach ([$aunt, $uncle] as $caregiver) {
            $this->assertFalse(Learner::query()->visibleTo($caregiver)->whereKey($c['learner']->id)->exists(), 'child is not visible');
            $this->assertFalse($caregiver->can('view', $c['learner']));
            Livewire::actingAs($caregiver)->test(ChildPage::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
            Livewire::actingAs($caregiver)->test(CaregiversPanel::class, ['learnerId' => $c['learner']->public_id])->assertNotFound();
            $this->assertSame(0, Guardianship::query()->where('user_id', $caregiver->id)->effective()->count());
            $this->assertSame(1, Guardianship::query()->where('user_id', $caregiver->id)->paused()->count());
        }

        $this->actingAs($aunt)->get('/app/children')->assertOk()->assertSee('Your access to one child is paused')->assertDontSee('Kanyana');
        $this->actingAs($aunt)->get('/app')
            ->assertOk()
            ->assertSee('Your access to one child is paused')
            ->assertSee('None of your children are available right now')
            ->assertSee('All my children')
            ->assertDontSee('Kanyana');

        // authority is NOT transferred: the rows are untouched, so nobody was promoted
        $this->assertSame($before, Guardianship::query()->where('learner_id', $c['learner']->id)->orderBy('id')->get(['user_id', 'is_primary', 'can_consent', 'can_manage_profile', 'can_manage_caregivers'])->toArray());

        // reactivating the primary restores access
        $c['guardian']->forceFill(['status' => 'active'])->save();
        $this->assertTrue(Learner::query()->visibleTo($aunt->fresh())->whereKey($c['learner']->id)->exists());
        $this->assertSame(0, Guardianship::query()->where('user_id', $aunt->id)->paused()->count());
    }

    public function test_a_deleted_primary_account_also_pauses_access(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);

        $c['guardian']->delete(); // soft delete

        $this->assertFalse(Learner::query()->visibleTo($aunt)->whereKey($c['learner']->id)->exists());
        $this->assertSame(1, Guardianship::query()->where('user_id', $aunt->id)->paused()->count());
    }

    public function test_an_invitation_cannot_be_accepted_while_the_primary_guardian_is_suspended(): void
    {
        $c = $this->child();
        [, $token] = $this->invite($c);
        $aunt = User::factory()->create(['email' => 'aunt@example.test']);
        $c['guardian']->forceFill(['status' => 'suspended'])->save();

        $this->refuses(fn () => app(AcceptCaregiverInvitation::class)->handle($aunt, $token, true), ValidationException::class);
        $this->assertSame(0, Guardianship::query()->where('user_id', $aunt->id)->count());
    }

    public function test_the_data_export_lists_acknowledgements_without_names(): void
    {
        $c = $this->child();
        $aunt = $this->accepted($c);

        $export = app(ChildDataExport::class)->build($c['guardian'], $c['learner']->public_id);

        $this->assertCount(1, $export['additional_adult_notice_acknowledgements']);
        $this->assertStringNotContainsString($aunt->name, json_encode($export, JSON_THROW_ON_ERROR));
    }

    public function test_deleting_the_child_keeps_the_acknowledgement_but_not_the_link_to_the_child(): void
    {
        $c = $this->child();
        $this->accepted($c);

        app(DeleteLearner::class)->handle($c['guardian'], $c['learner']);

        $this->assertSame(1, NoticeAcknowledgement::query()->count());
        $this->assertNull(NoticeAcknowledgement::query()->firstOrFail()->learner_id);
    }

    public function test_acknowledgements_are_append_only(): void
    {
        $c = $this->child();
        $this->accepted($c);
        $ack = NoticeAcknowledgement::query()->firstOrFail();

        $this->expectException(\LogicException::class);
        $ack->delete();
    }

    private function refuses(callable $fn, string $exception, string $message = ''): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $message.' '.$e->getMessage());

            return;
        }
        $this->fail($message !== '' ? $message : "Expected {$exception}");
    }
}
