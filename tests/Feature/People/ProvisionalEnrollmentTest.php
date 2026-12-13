<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\CreateProvisionalEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\People\Notifications\GuardianEnrolmentInvitation;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/**
 * Design principle D14: a provisional enrolment must hold NO information about the child.
 */
final class ProvisionalEnrollmentTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    public function test_the_table_has_exactly_the_approved_columns_and_none_that_describe_a_child(): void
    {
        $columns = Schema::getColumnListing('provisional_enrollments');

        $this->assertEqualsCanonicalizing(ProvisionalEnrollment::ALLOWED_COLUMNS, $columns, 'A column was added to provisional_enrollments. It needs a privacy review, see D14.');

        foreach (['name', 'first', 'last', 'birth', 'dob', 'age', 'sex', 'gender', 'photo', 'language', 'note', 'comment', 'health', 'disab', 'address', 'phone'] as $forbidden) {
            foreach ($columns as $column) {
                $this->assertStringNotContainsString($forbidden, $column, "Column [{$column}] looks like child data.");
            }
        }
    }

    public function test_the_invitation_action_accepts_no_child_details(): void
    {
        $method = new \ReflectionMethod(CreateProvisionalEnrollment::class, 'handle');
        $names = array_map(fn (\ReflectionParameter $p): string => $p->getName(), $method->getParameters());

        $this->assertSame(['actor', 'class', 'guardianEmail'], $names, 'The only inputs are who invites, which class and the guardian email.');
    }

    public function test_a_school_admin_can_invite_a_guardian_and_the_record_is_minimal(): void
    {
        $a = $this->makeSchool('A');
        [$record, $token] = $this->invite($a['admin'], $a['assignedClass'], 'Parent@Example.Test');

        $this->assertSame('invited', $record->status);
        $this->assertSame($a['school']->id, $record->school_id);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $record->reference_code);
        $this->assertTrue($record->expires_at->isFuture());
        $this->assertContains('provisional_enrollment.created', AuditLog::query()->pluck('action')->all());
    }

    public function test_the_guardian_email_is_encrypted_at_rest_and_the_token_is_never_stored(): void
    {
        $a = $this->makeSchool('A');
        [$record, $token] = $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test');

        $raw = (array) DB::table('provisional_enrollments')->where('id', $record->id)->first();
        $dump = json_encode($raw, JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('parent@example.test', $dump, 'Email must not be stored in clear.');
        $this->assertStringNotContainsString($token, $dump, 'The token itself must never be stored, only its hash.');
        $this->assertSame(hash('sha256', $token), $raw['token_hash']);
        $this->assertSame('parent@example.test', $record->fresh()->guardian_email, 'It must still decrypt for sending.');
        $this->assertStringNotContainsString($token, json_encode($record->toArray(), JSON_THROW_ON_ERROR), 'Hashes must be hidden from serialisation.');
    }

    public function test_the_email_contains_the_school_and_class_and_a_private_link_but_nothing_about_a_child(): void
    {
        $a = $this->makeSchool('A');
        Notification::fake();

        [$record, $token] = app(CurrentSchool::class)->runAs($a['school']->id, fn () => app(CreateProvisionalEnrollment::class)->handle($a['admin'], $a['assignedClass'], 'parent@example.test'));

        Notification::assertSentOnDemand(GuardianEnrolmentInvitation::class, function (GuardianEnrolmentInvitation $n, array $channels, $notifiable) use ($token): bool {
            $mail = $n->toMail($notifiable);
            $text = implode(' ', array_merge([$mail->subject], $mail->introLines, [$mail->actionUrl], $mail->outroLines));

            $this->assertStringContainsString('School A', $text);
            $this->assertStringContainsString('Class A-assigned', $text);
            $this->assertStringContainsString('/invitation/'.$token, $text);
            $this->assertStringContainsString('not shared any information about your child', $text);

            return true;
        });
    }

    public function test_an_assigned_teacher_can_invite_but_an_unassigned_one_and_other_schools_cannot(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        [$ok] = $this->invite($a['teacher'], $a['assignedClass']);
        $this->assertNotNull($ok->id);

        foreach ([
            [$a['otherTeacher'], $a['assignedClass'], $a['school']],   // teacher not assigned to this class
            [$a['teacher'], $a['unassignedClass'], $a['school']],      // class they do not teach
            [$b['admin'], $a['assignedClass'], $a['school']],          // admin of another school
            [User::factory()->create(), $a['assignedClass'], $a['school']],
        ] as [$actor, $class, $school]) {
            try {
                app(CurrentSchool::class)->runAs($school->id, fn () => app(CreateProvisionalEnrollment::class)->handle($actor, $class, 'x@example.test'));
                $this->fail('Should have been denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, ProvisionalEnrollment::query()->withoutGlobalScopes()->count());
    }

    public function test_a_second_open_invitation_for_the_same_guardian_and_class_is_rejected(): void
    {
        $a = $this->makeSchool('A');
        $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test');

        $this->expectException(ValidationException::class);
        $this->invite($a['admin'], $a['assignedClass'], 'PARENT@example.test');
    }

    public function test_bad_email_addresses_are_rejected(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(ValidationException::class);
        $this->invite($a['admin'], $a['assignedClass'], 'not-an-email');
    }

    public function test_the_expiry_is_clamped_to_at_most_30_days(): void
    {
        config(['akabago.provisional_enrollment.expiry_days' => 400]);
        $a = $this->makeSchool('A');

        [$record] = $this->invite($a['admin'], $a['assignedClass']);

        $this->assertTrue($record->expires_at->lessThanOrEqualTo(now()->addDays(30)->addMinute()));
    }

    public function test_staff_see_only_a_masked_address(): void
    {
        $a = $this->makeSchool('A');
        [$record] = $this->invite($a['admin'], $a['assignedClass'], 'janet@example.test');

        $this->assertSame('ja***@example.test', $record->maskedEmail());
    }
}
