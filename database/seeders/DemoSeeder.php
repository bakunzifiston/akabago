<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Activities\Models\ActivityAttemptResponse;
use App\Modules\Activities\Models\ActivityTranslation;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Actions\CreateContentItem;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentTranslation;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\NoticeAcknowledgement;
use App\Modules\People\Models\PolicyDocument;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Notifications\InAppNotification;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\Demo\DemoDirectory as D;
use Database\Seeders\Demo\DemoDocument;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * A complete, connected, FICTIONAL demo environment: two schools, every role, classes, learners, caregivers, activities,
 * attempts and notifications.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Safety:
 *  - REFUSES to run unless the environment is `local` or `testing`, so demo accounts (whose passwords can be derived
 *    from this repository) can never reach production.
 *  - NON-DESTRUCTIVE and REPEATABLE: nothing is deleted; every record is found by a deterministic key and created
 *    only if missing. Run it as often as you like.
 *  - It only ever touches demo records: people use the reserved `demo.akabago.test` address domain, schools use
 *    `DEMO-` codes, classes and activities are labelled "(demo)". Real accounts and data are never read or changed.
 *  - No official REB curriculum is invented: levels are placeholders, and the demo "words" are a handful of everyday
 *    nouns that a native speaker has NOT reviewed. Audio is a plain tone, not recorded speech.
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Learner> */
    private array $learners = [];

    /** @var array<string, SchoolClass> */
    private array $classes = [];

    /** @var array<string, School> */
    private array $schools = [];

    /** @var array<string, SchoolMembership> */
    private array $memberships = [];

    /** @var array<string, ContentItem> */
    private array $items = [];

    /** @var array<string, ActivityVersion> */
    private array $activities = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoSeeder creates fake people with well-known demo passwords and only runs in local or testing environments.');
        }

        $this->call([LanguageReferenceSeeder::class, ConsentReferenceSeeder::class]);
        // DEMO ONLY: a real environment enables content languages as a deliberate decision on the Languages page.
        Language::query()->whereIn('code', ['en', 'rw'])->update(['is_content_language' => true]);

        $this->people();
        $this->schoolsAndClasses();
        $this->children();
        $this->caregivers();
        $this->invitations();
        $this->content();
        $this->attempts();
        $this->notifications();

        DemoDocument::write();
        $this->command?->info('Demo environment ready. Accounts and passwords: docs/demo-accounts.md (git-ignored).');
    }

    // --- people -------------------------------------------------------------------------------------------------

    private function people(): void
    {
        foreach (D::accounts() as $key => $account) {
            $email = D::email($key);
            $user = User::query()->where('email', $email)->first() ?? new User(['email' => $email]);

            // Only demo-domain addresses are ever addressed here, so this can never change a real account.
            $user->forceFill([
                'name' => $account['name'],
                'password' => D::password($key),
                'locale' => in_array($key, ['a.guardian2', 'b.guardian1', 'b.caregiver1'], true) ? 'rw' : 'en',
                'status' => $key === 'a.guardian.suspended' ? User::STATUS_SUSPENDED : User::STATUS_ACTIVE,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            if (array_key_exists($key, D::pins()) && ($user->pin_hash === null || ! Hash::check(D::pin($key), $user->pin_hash))) {
                $user->pin_hash = Hash::make(D::pin($key));
            }

            if (! $user->exists || $user->isDirty()) {
                $user->save();
            }

            $this->users[$key] = $user;
        }

        foreach (['super' => PlatformRole::SuperAdmin, 'platform' => PlatformRole::PlatformAdmin, 'author' => PlatformRole::ContentAdmin, 'reviewer' => PlatformRole::ContentAdmin] as $key => $role) {
            PlatformRoleAssignment::query()->firstOrCreate(['user_id' => $this->users[$key]->id, 'role' => $role->value]);
        }
    }

    // --- schools, classes, staff --------------------------------------------------------------------------------

    private function schoolsAndClasses(): void
    {
        // Placeholder levels, flagged. Real level names and ages come from verified REB documents, which we do not have.
        $level = EducationLevel::query()->firstOrCreate(['code' => 'demo-level'], ['sequence' => 1, 'is_placeholder' => true]);
        $grades = [];
        foreach ([1 => 'DEMO level A (placeholder)', 2 => 'DEMO level B (placeholder)'] as $n => $name) {
            $grades[$n] = GradeLevel::query()->firstOrCreate(['code' => "demo-grade-{$n}"], ['education_level_id' => $level->id, 'name' => $name, 'sequence' => $n, 'is_placeholder' => true]);
        }

        $defs = [
            'a' => ['name' => 'DEMO Inyange Nursery School', 'code' => 'DEMO-INY-01', 'type' => 'private', 'locale' => 'rw',
                'classes' => ['a1' => ['Sunflowers (demo)', 1, 'a.teacher1', 'main'], 'a2' => ['Hummingbirds (demo)', 2, 'a.teacher2', 'main']],
                'admin' => 'a.admin', 'teachers' => ['a.teacher1', 'a.teacher2', 'multi']],
            'b' => ['name' => 'DEMO Umurava Primary School', 'code' => 'DEMO-UMU-01', 'type' => 'public', 'locale' => 'en',
                'classes' => ['b1' => ['Lakeside (demo)', 1, 'b.teacher1', 'main'], 'b2' => ['Hilltop (demo)', 2, 'b.teacher2', 'main']],
                'admin' => 'b.admin', 'teachers' => ['b.teacher1', 'b.teacher2']],
        ];

        foreach ($defs as $sk => $def) {
            $school = School::query()->firstOrCreate(['school_code' => $def['code']], ['name' => $def['name'], 'type' => $def['type'], 'default_locale' => $def['locale'], 'status' => School::STATUS_ACTIVE]);
            $this->schools[$sk] = $school;

            $this->memberships[$def['admin']] = SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $this->users[$def['admin']]->id, 'type' => 'school_admin'],
                ['status' => 'active', 'started_on' => now()->subMonths(3)->toDateString()],
            );
            foreach ($def['teachers'] as $i => $key) {
                $this->memberships[$key] = SchoolMembership::query()->firstOrCreate(
                    ['school_id' => $school->id, 'user_id' => $this->users[$key]->id, 'type' => 'teacher'],
                    ['status' => 'active', 'started_on' => now()->subMonths(3)->toDateString(), 'staff_number' => strtoupper($sk).'-T'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                );
            }

            app(CurrentSchool::class)->runAs($school->id, function () use ($def, $grades): void {
                $year = AcademicYear::query()->firstOrCreate(
                    ['name' => 'DEMO '.now()->year],
                    ['starts_on' => now()->startOfYear()->toDateString(), 'ends_on' => now()->endOfYear()->toDateString(), 'is_current' => true],
                );

                foreach ($def['classes'] as $ck => [$name, $grade, $teacherKey, $role]) {
                    $class = SchoolClass::query()->firstOrCreate(
                        ['academic_year_id' => $year->id, 'grade_level_id' => $grades[$grade]->id, 'name' => $name],
                        ['status' => 'active', 'capacity' => 25],
                    );
                    $this->classes[$ck] = $class;

                    ClassTeacherAssignment::query()->firstOrCreate(
                        ['school_class_id' => $class->id, 'school_membership_id' => $this->memberships[$teacherKey]->id, 'role' => $role],
                        ['starts_on' => now()->subMonths(2)->toDateString()],
                    );
                }
            });
        }

        // One person, two roles: assistant teacher at School A (Hummingbirds), and below also a guardian at School B.
        app(CurrentSchool::class)->runAs($this->schools['a']->id, fn () => ClassTeacherAssignment::query()->firstOrCreate(
            ['school_class_id' => $this->classes['a2']->id, 'school_membership_id' => $this->memberships['multi']->id, 'role' => 'assistant'],
            ['starts_on' => now()->subMonth()->toDateString()],
        ));
    }

    // --- learners, guardianships, consent, enrolment ------------------------------------------------------------

    private function children(): void
    {
        $notice = PolicyDocument::query()->where('type', PolicyDocument::TYPE_PRIVACY_NOTICE)->where('locale', 'en')->whereNull('retired_at')->orderByDesc('id')->firstOrFail();
        $purposes = ConsentPurpose::query()->get();

        // key => [guardian key, nickname, class key, relationship, birth month offset]
        $children = [
            'keza' => ['a.guardian1', 'Keza', 'a1', 'mother', 52],
            'gaju' => ['a.guardian1', 'Gaju', 'a2', 'mother', 41],
            'ineza' => ['a.guardian2', 'Ineza', 'a1', 'mother', 50],
            'tito' => ['a.guardian.suspended', 'Tito', 'a2', 'father', 46],
            'teta' => ['b.guardian1', 'Teta', 'b1', 'mother', 58],
            'niyo' => ['b.guardian1', 'Niyo', 'b2', 'mother', 66],
            'aime' => ['b.guardian2', 'Aimé', 'b1', 'father', 60],
            'dusabe' => ['multi', 'Dusabe', 'b2', 'mother', 63],
        ];

        foreach ($children as $key => [$gKey, $nickname, $classKey, $relationship, $ageMonths]) {
            $guardian = $this->users[$gKey];
            $born = now()->subMonths($ageMonths);

            $learner = Learner::query()->where('created_by_user_id', $guardian->id)->where('display_name', $nickname)->first()
                ?? Learner::query()->create(['display_name' => $nickname, 'birth_year' => $born->year, 'birth_month' => $born->month, 'status' => Learner::STATUS_ACTIVE, 'created_by_user_id' => $guardian->id]);
            $this->learners[$key] = $learner;

            Guardianship::query()->updateOrCreate(['learner_id' => $learner->id, 'user_id' => $guardian->id], [
                'relationship' => $relationship, 'is_primary' => true, 'can_view_progress' => true, 'can_manage_profile' => true,
                'can_consent' => true, 'can_manage_caregivers' => true, 'status' => Guardianship::STATUS_ACTIVE, 'revoked_at' => null,
            ]);

            foreach ($purposes as $purpose) {
                ConsentRecord::query()->firstOrCreate(
                    ['learner_id' => $learner->id, 'user_id' => $guardian->id, 'consent_purpose_id' => $purpose->id],
                    ['policy_document_id' => $notice->id, 'basis' => 'guardian_consent', 'status' => ConsentRecord::STATUS_GRANTED, 'granted_at' => now()->subWeeks(6)],
                );
            }

            $class = $this->classes[$classKey];
            app(CurrentSchool::class)->runAs($class->school_id, fn () => LearnerEnrollment::query()->firstOrCreate(
                ['learner_id' => $learner->id, 'school_class_id' => $class->id],
                ['status' => LearnerEnrollment::STATUS_ACTIVE, 'source' => 'demo_seed', 'enrolled_on' => now()->subWeeks(6)->toDateString()],
            ));
        }
    }

    // --- additional caregivers ----------------------------------------------------------------------------------

    private function caregivers(): void
    {
        $notice = PolicyDocument::query()->where('type', PolicyDocument::TYPE_PRIVACY_NOTICE)->where('locale', 'en')->whereNull('retired_at')->orderByDesc('id')->firstOrFail();

        foreach (['a.caregiver1' => ['keza', 'grandparent'], 'a.caregiver.paused' => ['tito', 'grandparent'], 'b.caregiver1' => ['teta', 'other']] as $key => [$child, $relationship]) {
            $learner = $this->learners[$child];

            // Limited access, exactly as AcceptCaregiverInvitation grants it.
            Guardianship::query()->updateOrCreate(['learner_id' => $learner->id, 'user_id' => $this->users[$key]->id], [
                'relationship' => $relationship, 'is_primary' => false, 'can_view_progress' => true, 'can_manage_profile' => false,
                'can_consent' => false, 'can_manage_caregivers' => false, 'status' => Guardianship::STATUS_ACTIVE, 'revoked_at' => null,
            ]);

            NoticeAcknowledgement::query()->firstOrCreate(
                ['user_id' => $this->users[$key]->id, 'learner_id' => $learner->id, 'context' => 'caregiver_access'],
                ['policy_document_id' => $notice->id, 'acknowledged_at' => now()->subWeeks(3)],
            );
        }
    }

    // --- pending invitations (usable links, listed in docs/demo-accounts.md) ------------------------------------

    private function invitations(): void
    {
        $school = $this->schools['a'];
        $guardianEmail = 'new-guardian@'.D::DOMAIN;
        $token = D::token('guardian-invitation');

        app(CurrentSchool::class)->runAs($school->id, function () use ($guardianEmail, $token): void {
            $invitation = ProvisionalEnrollment::query()->where('token_hash', ProvisionalEnrollment::hashToken($token))->first();
            $fields = ['expires_at' => now()->addDays(30)];

            if ($invitation === null) {
                ProvisionalEnrollment::query()->create($fields + [
                    'school_class_id' => $this->classes['a1']->id, 'reference_code' => 'DEMOGA01', 'guardian_email' => $guardianEmail,
                    'guardian_email_hash' => ProvisionalEnrollment::hashEmail($guardianEmail), 'token_hash' => ProvisionalEnrollment::hashToken($token),
                    'status' => ProvisionalEnrollment::STATUS_INVITED, 'invited_by_membership_id' => $this->memberships['a.admin']->id,
                ]);
            } elseif ($invitation->status === ProvisionalEnrollment::STATUS_INVITED) {
                $invitation->forceFill($fields)->save();
            }
        });

        $caregiverEmail = 'new-caregiver@'.D::DOMAIN;
        $ctoken = D::token('caregiver-invitation');
        $existing = CaregiverInvitation::query()->where('token_hash', CaregiverInvitation::hashToken($ctoken))->first();
        $expires = now()->addDays(CaregiverInvitation::VALID_DAYS);

        if ($existing === null) {
            CaregiverInvitation::query()->create([
                'learner_id' => $this->learners['gaju']->id, 'invited_by_user_id' => $this->users['a.guardian1']->id, 'email' => $caregiverEmail,
                'email_hash' => CaregiverInvitation::hashEmail($caregiverEmail), 'token_hash' => CaregiverInvitation::hashToken($ctoken),
                'relationship' => 'other', 'status' => CaregiverInvitation::STATUS_INVITED, 'expires_at' => $expires,
            ]);
        } elseif ($existing->status === CaregiverInvitation::STATUS_INVITED) {
            $existing->forceFill(['expires_at' => $expires])->save();
        }
    }

    // --- content and activities (through the real actions, so every rule applies) -------------------------------

    private function content(): void
    {
        $author = $this->users['author'];
        $reviewer = $this->users['reviewer'];
        $flow = app(AdvanceContentVersion::class);

        // en, rw, picture colour, tone frequency. Everyday nouns: a native speaker has NOT reviewed the Kinyarwanda.
        $words = [
            'cow' => ['inka', [196, 110, 60], 262], 'dog' => ['imbwa', [90, 120, 190], 294], 'cat' => ['injangwe', [200, 150, 60], 330],
            'book' => ['igitabo', [60, 140, 90], 349], 'house' => ['inzu', [190, 80, 80], 392], 'sun' => ['izuba', [240, 190, 40], 440],
        ];

        foreach ($words as $en => [$rw, $rgb, $freq]) {
            if ($this->itemByTitle($en) !== null) {
                $this->items[$en] = $this->itemByTitle($en);

                continue;
            }

            $item = app(CreateContentItem::class)->handle($author, 'word');
            $version = $item->versions()->firstOrFail();
            app(SaveContentTranslation::class)->handle($author, $version, 'en', $en, null, null);
            app(SaveContentTranslation::class)->handle($author, $version, 'rw', $rw, null, null);

            $storage = app(MediaStorage::class);
            app(AttachMedia::class)->handle($author, $version, $storage->store($author, $this->picture($en, $rgb), "{$en}.png"), null, "A simple demo picture for the word {$en}");
            app(AttachMedia::class)->handle($author, $version, $storage->store($author, $this->tone($freq), "{$en}-en.wav"), 'en', null);
            app(AttachMedia::class)->handle($author, $version, $storage->store($author, $this->tone($freq + 40), "{$rw}-rw.wav"), 'rw', null);

            $flow->submit($author, $version);
            foreach ($version->fresh()->translations as $t) {
                $flow->reviewTranslation($reviewer, $t);
            }
            $flow->approve($reviewer, $version->fresh());
            $flow->publish($reviewer, $version->fresh());
            $this->items[$en] = $item->fresh();
        }

        // One item waiting for review and one draft, so the content administrator's home page and notifications are real.
        foreach (['water' => ['amazi', true], 'child' => ['umwana', false]] as $en => [$rw, $submit]) {
            if (($existing = $this->itemByTitle($en)) !== null) {
                $this->items[$en] = $existing;

                continue;
            }

            $item = app(CreateContentItem::class)->handle($author, 'word');
            $version = $item->versions()->firstOrFail();
            app(SaveContentTranslation::class)->handle($author, $version, 'en', $en, null, null);
            app(SaveContentTranslation::class)->handle($author, $version, 'rw', $rw, null, null);
            if ($submit) {
                $flow->submit($author, $version);
            }
            $this->items[$en] = $item->fresh();
        }

        // key => [type, English title, Kinyarwanda title, instructions, words]
        $activities = [
            'farm' => ['picture_to_word', 'Farm and home words (demo)', 'Amagambo yo ku murima no mu rugo (demo)', 'Tap the word that matches the picture.', ['cow', 'dog', 'cat', 'book']],
            'home' => ['picture_to_word', 'House and sun (demo)', 'Inzu n\'izuba (demo)', 'Tap the word that matches the picture.', ['house', 'sun', 'book', 'cat']],
            'listen' => ['listen_and_choose', 'Listen and choose (demo)', 'Umva uhitemo (demo)', 'Listen, then tap the right picture.', ['cow', 'dog', 'house', 'sun']],
        ];

        foreach ($activities as $key => [$type, $en, $rw, $instructions, $wordKeys]) {
            $existing = ActivityTranslation::query()->where('locale', 'en')->where('title', $en)
                ->whereIn('activity_version_id', ActivityVersion::query()->where('created_by_user_id', $author->id)->select('id'))->first();

            if ($existing !== null) {
                $this->activities[$key] = ActivityVersion::query()->findOrFail($existing->activity_version_id);

                continue;
            }

            $manage = app(ManageActivity::class);
            $activity = $manage->create($author, $type);
            $version = $activity->versions()->firstOrFail();
            $manage->saveStructure($author, $version, ['options' => 3], array_map(fn (string $w): int => $this->items[$w]->id, $wordKeys));
            $manage->saveTranslation($author, $version->fresh(), 'en', $en, $instructions);
            $manage->saveTranslation($author, $version->fresh(), 'rw', $rw, null);
            app(PublishActivity::class)->publish($reviewer, $version->fresh());
            $this->activities[$key] = $version->fresh();
        }
    }

    private function itemByTitle(string $en): ?ContentItem
    {
        $translation = ContentTranslation::query()->where('locale', 'en')->where('title', $en)
            ->whereIn('content_item_version_id', ContentItemVersion::query()->where('created_by_user_id', $this->users['author']->id)->select('id'))->first();

        return $translation === null ? null : ContentItem::query()->find(ContentItemVersion::query()->whereKey($translation->content_item_version_id)->value('content_item_id'));
    }

    // --- practice history (the guardian's own child's attempts: visible to that guardian and their caregivers only) ---

    private function attempts(): void
    {
        $plan = [
            'keza' => [['farm', 12, 4], ['farm', 8, 4], ['listen', 5, 3], ['home', 2, 4]],
            'gaju' => [['farm', 9, 2], ['home', 6, 3], ['farm', 1, 3]],
            'ineza' => [['home', 10, 3], ['farm', 4, 4]],
            'tito' => [['farm', 7, 2]],
            'teta' => [['farm', 11, 3], ['listen', 6, 3], ['listen', 3, 4]],
            'niyo' => [['home', 5, 2], ['home', 2, 4]],
            'aime' => [['farm', 8, 1], ['farm', 4, 3], ['home', 1, 4]],
            'dusabe' => [['listen', 9, 2], ['farm', 3, 3]],
        ];

        foreach ($plan as $child => $attempts) {
            foreach ($attempts as $n => [$activityKey, $daysAgo, $correct]) {
                $uuid = $this->uuid("attempt|{$child}|{$n}");
                if (ActivityAttempt::query()->where('client_uuid', $uuid)->exists()) {
                    continue;
                }

                $version = $this->activities[$activityKey];
                $ids = $version->items()->orderBy('sequence')->pluck('content_item_id')->map(fn ($i): int => (int) $i)->all();

                $attempt = ActivityAttempt::query()->create([
                    'client_uuid' => $uuid, 'learner_id' => $this->learners[$child]->id, 'activity_version_id' => $version->id, 'content_locale' => $activityKey === 'farm' && $n % 2 ? 'rw' : 'en',
                    'occurred_at' => now()->subDays($daysAgo)->setTime(9 + $n, 15), 'duration_seconds' => 70 + ($n * 17) % 90, 'outcome' => 'completed',
                    'questions_total' => count($ids), 'questions_correct' => min($correct, count($ids)),
                ]);

                foreach ($ids as $i => $target) {
                    $right = $i < $correct;
                    ActivityAttemptResponse::query()->create([
                        'activity_attempt_id' => $attempt->id, 'sequence' => $i + 1, 'target_item_id' => $target,
                        'chosen_item_id' => $right ? $target : $ids[($i + 1) % count($ids)], 'is_correct' => $right, 'tries' => $right ? 1 : 2,
                    ]);
                }
            }
        }
    }

    // --- notifications (deterministic ids: a repeat run updates, never duplicates) ------------------------------

    private function notifications(): void
    {
        $item = $this->items['water'];
        $notices = [
            ['a.teacher1', 'class.teacher_assigned', ['class' => $this->classes['a1']->public_id, 'name' => $this->classes['a1']->name], 20, true],
            ['a.teacher2', 'class.teacher_assigned', ['class' => $this->classes['a2']->public_id, 'name' => $this->classes['a2']->name], 20, false],
            ['multi', 'class.teacher_assigned', ['class' => $this->classes['a2']->public_id, 'name' => $this->classes['a2']->name], 14, false],
            ['b.teacher1', 'class.teacher_assigned', ['class' => $this->classes['b1']->public_id, 'name' => $this->classes['b1']->name], 20, true],
            ['a.admin', 'school.guardian_enrolled', ['class' => $this->classes['a1']->public_id, 'name' => $this->classes['a1']->name], 6, false],
            ['a.admin', 'school.guardian_enrolled', ['class' => $this->classes['a2']->public_id, 'name' => $this->classes['a2']->name], 4, true],
            ['b.admin', 'school.guardian_enrolled', ['class' => $this->classes['b1']->public_id, 'name' => $this->classes['b1']->name], 5, false],
            ['a.guardian1', 'guardian.caregiver_accepted', ['learner' => $this->learners['keza']->public_id, 'name' => $this->users['a.caregiver1']->name], 21, true],
            ['b.guardian1', 'guardian.caregiver_accepted', ['learner' => $this->learners['teta']->public_id, 'name' => $this->users['b.caregiver1']->name], 21, false],
            ['reviewer', 'content.review_requested', ['item' => $item->public_id, 'code' => $item->content_code, 'version' => '1'], 1, false],
            ['author', 'content.approved', ['item' => $this->items['cow']->public_id, 'code' => $this->items['cow']->content_code, 'version' => '1'], 12, true],
        ];

        foreach ($notices as $i => [$key, $kind, $params, $daysAgo, $read]) {
            $user = $this->users[$key];
            $id = $this->uuid("notification|{$key}|{$kind}|{$i}");
            $when = now()->subDays($daysAgo);

            DatabaseNotification::query()->firstOrCreate(['id' => $id], [
                'type' => InAppNotification::class, 'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                'data' => ['kind' => $kind, 'params' => $params], 'read_at' => $read ? $when->copy()->addHour() : null,
                'created_at' => $when, 'updated_at' => $when,
            ]);
        }
    }

    // --- helpers ------------------------------------------------------------------------------------------------

    private function uuid(string $seed): string
    {
        $h = hash('sha256', 'akabago-demo|'.$seed);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-4'.substr($h, 13, 3).'-a'.substr($h, 17, 3).'-'.substr($h, 20, 12);
    }

    /** A simple labelled picture: coloured square, white disc and the word's first letter. Plainly a placeholder. */
    private function picture(string $word, array $rgb): string
    {
        $img = imagecreatetruecolor(240, 240);
        imagefill($img, 0, 0, imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]));
        imagefilledellipse($img, 120, 120, 170, 170, imagecolorallocate($img, 255, 255, 255));

        $letter = imagecreatetruecolor(8, 16);
        imagefill($letter, 0, 0, imagecolorallocate($letter, 255, 255, 255));
        imagestring($letter, 5, 0, 0, strtoupper($word[0]), imagecolorallocate($letter, $rgb[0], $rgb[1], $rgb[2]));
        imagecopyresized($img, $letter, 84, 56, 0, 0, 72, 128, 8, 16);

        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /** Half a second of a plain sine tone as a valid WAV file. A placeholder: NOT recorded speech. */
    private function tone(int $frequency): string
    {
        $rate = 8000;
        $samples = '';
        for ($i = 0; $i < $rate / 2; $i++) {
            $samples .= pack('v', (int) (sin(2 * M_PI * $frequency * $i / $rate) * 9000) & 0xFFFF);
        }

        return 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16).'data'.pack('V', strlen($samples)).$samples;
    }
}
