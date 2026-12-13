<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\ActivateLearner;
use App\Modules\People\Actions\DeclineInvitation;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** The only way a child profile can come into existence, and the guarantees around it. */
final class ActivationTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    /** @return array{0: array<string, mixed>, 1: ProvisionalEnrollment, 2: string, 3: User} */
    private function invitedGuardian(): array
    {
        $a = $this->makeSchool('A');
        [$invitation, $token] = $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test');

        return [$a, $invitation, $token, User::factory()->create()];
    }

    private function rows(string $table): int
    {
        return DB::table($table)->count();
    }

    public function test_before_activation_no_child_information_exists_anywhere(): void
    {
        $this->invitedGuardian();

        foreach (['learners', 'guardianships', 'learner_enrollments', 'consent_records'] as $table) {
            $this->assertSame(0, $this->rows($table), "{$table} must be empty until a guardian consents.");
        }
    }

    public function test_activation_creates_everything_in_one_go_and_closes_the_invitation(): void
    {
        [$a, $invitation, $token, $guardian] = $this->invitedGuardian();

        $learner = app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());

        $this->assertSame('Little Kanyana', $learner->display_name);
        $this->assertSame(1, $this->rows('learners'));
        $this->assertSame(1, Guardianship::query()->where('learner_id', $learner->id)->where('user_id', $guardian->id)->where('is_primary', true)->count());
        $this->assertSame($this->purposeCount(), ConsentRecord::query()->where('learner_id', $learner->id)->where('status', 'granted')->count());

        $enrollment = LearnerEnrollment::query()->withoutGlobalScopes()->where('learner_id', $learner->id)->firstOrFail();
        $this->assertSame($a['assignedClass']->id, $enrollment->school_class_id);
        $this->assertSame($a['school']->id, $enrollment->school_id);

        $closed = $invitation->fresh();
        $this->assertSame('activated', $closed->status);
        $this->assertSame($learner->id, $closed->activated_learner_id);
        $this->assertSame('[removed]', $closed->guardian_email, 'The guardian contact must be erased once the invitation has done its job.');
        $this->assertContains('learner.activated', AuditLog::query()->pluck('action')->all());

        $audit = json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Little Kanyana', $audit, 'Children\'s names must never reach the audit log.');
    }

    public function test_the_consent_records_point_at_the_notice_the_guardian_saw(): void
    {
        [, , $token, $guardian] = $this->invitedGuardian();

        $learner = app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());

        foreach (ConsentRecord::query()->where('learner_id', $learner->id)->with('policyDocument')->get() as $record) {
            $this->assertSame('privacy_notice', $record->policyDocument->type);
            $this->assertSame('guardian_consent', $record->basis);
        }
    }

    public function test_each_required_consent_must_be_given_or_nothing_is_created(): void
    {
        foreach (['consent_learner_profile', 'consent_school_enrolment'] as $missing) {
            [, $invitation, $token, $guardian] = $this->invitedGuardian();

            try {
                app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation([$missing => false]));
                $this->fail("Missing {$missing} must be refused.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($missing, $e->errors());
            }

            $this->assertSame(0, $this->rows('learners'), "No child may exist when {$missing} is not ticked.");
            $this->assertSame(0, $this->rows('consent_records'));
            $this->assertSame('invited', $invitation->fresh()->status, 'The invitation must stay usable.');

            DB::table('provisional_enrollments')->delete();
        }
    }

    public function test_a_failure_part_way_through_leaves_nothing_behind(): void
    {
        [, $invitation, $token, $guardian] = $this->invitedGuardian();

        // Make the last-but-one step fail AFTER the learner and guardianship were written.
        LearnerEnrollment::creating(fn () => throw new \RuntimeException('simulated failure'));

        try {
            app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());
            $this->fail('Expected the simulated failure.');
        } catch (\RuntimeException) {
            $this->addToAssertionCount(1);
        }

        foreach (['learners', 'guardianships', 'consent_records', 'learner_enrollments'] as $table) {
            $this->assertSame(0, $this->rows($table), "{$table} must be rolled back.");
        }
        $this->assertSame('invited', $invitation->fresh()->status);
        $this->assertNotSame('[removed]', $invitation->fresh()->guardian_email);
    }

    public function test_an_invitation_can_only_be_used_once(): void
    {
        [, , $token, $guardian] = $this->invitedGuardian();
        app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());

        $this->expectException(ValidationException::class);
        app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation(['display_name' => 'Second child']));
    }

    public function test_expired_wrong_and_malformed_tokens_are_refused(): void
    {
        [, $invitation, $token, $guardian] = $this->invitedGuardian();

        foreach (['x', str_repeat('a', 48), $token.'x', ''] as $bad) {
            try {
                app(ActivateLearner::class)->handle($guardian, $bad, $this->validActivation());
                $this->fail('Bad token accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $invitation->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->expectException(ValidationException::class);
        app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());
    }

    public function test_input_is_validated(): void
    {
        foreach ([
            ['display_name' => ''],
            ['display_name' => str_repeat('x', 101)],
            ['birth_year' => 1900],
            ['birth_year' => (int) now()->year + 3],
            ['birth_year' => (int) now()->year - 4, 'birth_month' => 13],
            ['birth_year' => null, 'birth_month' => 5],
            ['relationship' => 'stranger'],
        ] as $bad) {
            [, , $token, $guardian] = $this->invitedGuardian();
            try {
                app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation($bad));
                $this->fail('Invalid input accepted: '.json_encode($bad));
            } catch (ValidationException) {
                $this->assertSame(0, $this->rows('learners'));
            }
            DB::table('provisional_enrollments')->delete();
        }
    }

    public function test_in_production_a_draft_notice_blocks_registration_but_an_approved_one_allows_it(): void
    {
        [, , $token, $guardian] = $this->invitedGuardian();
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());
            $this->fail('Registration must be blocked while only a draft notice exists.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('consent', $e->errors());
        }
        $this->assertSame(0, $this->rows('learners'));

        $this->approveNotice();
        $learner = app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation());
        $this->assertSame(1, $this->rows('learners'));
        $this->assertSame('1.0', ConsentRecord::query()->where('learner_id', $learner->id)->with('policyDocument')->firstOrFail()->policyDocument->version);
    }

    public function test_declining_erases_the_contact_and_creates_nothing(): void
    {
        [, $invitation, $token] = $this->invitedGuardian();

        $this->assertTrue(app(DeclineInvitation::class)->handle($token));

        $row = $invitation->fresh();
        $this->assertSame('declined', $row->status);
        $this->assertSame('[removed]', $row->guardian_email);
        $this->assertSame(0, $this->rows('learners'));
        $this->assertFalse(app(DeclineInvitation::class)->handle($token), 'A closed invitation cannot be declined again.');
    }

    public function test_activation_runs_in_the_invitations_school_not_whatever_school_is_active(): void
    {
        [$a, , $token, $guardian] = $this->invitedGuardian();
        $b = $this->makeSchool('B');

        // The guardian's request happens to carry another school's context: it must not matter.
        $learner = app(CurrentSchool::class)->runAs($b['school']->id, fn () => app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation()));

        $enrollment = LearnerEnrollment::query()->withoutGlobalScopes()->where('learner_id', $learner->id)->firstOrFail();
        $this->assertSame($a['school']->id, $enrollment->school_id);
        $this->assertSame(1, Learner::query()->count());
    }
}
