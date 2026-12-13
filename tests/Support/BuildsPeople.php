<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\CreateProvisionalEnrollment;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\PolicyDocument;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\ConsentReferenceSeeder;
use Illuminate\Support\Facades\Notification;

/** Fake guardians, children and invitations for tests. Never real data. */
trait BuildsPeople
{
    protected function seedConsentReference(): void
    {
        $this->seed(ConsentReferenceSeeder::class);
    }

    /** Publishes an approved notice, as counsel eventually would. */
    protected function approveNotice(): void
    {
        PolicyDocument::query()->where('status', 'draft')->get()->each(function (PolicyDocument $draft): void {
            PolicyDocument::query()->create([
                'type' => $draft->type, 'version' => '1.0', 'locale' => $draft->locale,
                'body' => 'APPROVED TEST NOTICE', 'status' => PolicyDocument::STATUS_APPROVED, 'effective_from' => now()->subDay(),
            ]);
        });
    }

    /**
     * An active child, guarded by a new guardian, enrolled in the class.
     *
     * @return array{learner: Learner, guardian: User}
     */
    protected function makeChildInClass(SchoolClass $class, string $name, ?User $guardian = null): array
    {
        $guardian ??= User::factory()->create(['name' => 'Guardian of '.$name]);
        $learner = Learner::factory()->create(['display_name' => $name, 'created_by_user_id' => $guardian->id]);
        Guardianship::factory()->create(['learner_id' => $learner->id, 'user_id' => $guardian->id]);

        app(CurrentSchool::class)->runAs($class->school_id, fn () => LearnerEnrollment::factory()->create([
            'learner_id' => $learner->id, 'school_class_id' => $class->id,
        ]));

        return ['learner' => $learner, 'guardian' => $guardian];
    }

    /** @return array{0: ProvisionalEnrollment, 1: string} */
    protected function invite(User $inviter, SchoolClass $class, string $email = 'parent@example.test'): array
    {
        Notification::fake();

        return app(CurrentSchool::class)->runAs($class->school_id, fn () => app(CreateProvisionalEnrollment::class)->handle($inviter, $class, $email));
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    protected function validActivation(array $override = []): array
    {
        return [...[
            'display_name' => 'Little Kanyana',
            'birth_year' => (int) now()->year - 5,
            'birth_month' => 6,
            'relationship' => 'mother',
            'consent_learner_profile' => true,
            'consent_school_enrolment' => true,
        ], ...$override];
    }

    protected function purposeCount(): int
    {
        return ConsentPurpose::query()->count();
    }
}
