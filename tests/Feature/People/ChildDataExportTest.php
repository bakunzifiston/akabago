<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\PolicyDocument;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BuildsActivities;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class ChildDataExportTest extends TestCase
{
    use BuildsActivities, BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedConsentReference();
        $this->enableContentLanguages('en');
    }

    /** @return array{0: User, 1: Learner} */
    private function childWithHistory(): array
    {
        $a = $this->makeSchool('A');
        ['learner' => $learner, 'guardian' => $guardian] = $this->makeChildInClass($a['unassignedClass'], 'Export Child');
        $other = User::factory()->create(['name' => 'Second Grown-up']);
        Guardianship::factory()->create(['learner_id' => $learner->id, 'user_id' => $other->id]);
        ConsentRecord::query()->create([
            'learner_id' => $learner->id, 'user_id' => $guardian->id, 'consent_purpose_id' => ConsentPurpose::query()->firstOrFail()->id,
            'policy_document_id' => PolicyDocument::query()->firstOrFail()->id, 'basis' => 'guardian_consent', 'status' => 'granted', 'granted_at' => now(),
        ]);
        [, $version] = $this->playableActivity();
        ActivityAttempt::query()->create([
            'client_uuid' => (string) Str::uuid(), 'learner_id' => $learner->id, 'activity_version_id' => $version->id, 'content_locale' => 'en',
            'occurred_at' => now(), 'duration_seconds' => 30, 'outcome' => 'completed', 'questions_total' => 4, 'questions_correct' => 3,
        ]);

        return [$guardian, $learner];
    }

    private function confirmed(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_a_guardian_downloads_everything_held_about_their_child(): void
    {
        [$guardian, $learner] = $this->childWithHistory();

        $response = $this->confirmed($guardian)->get(route('people.child.export', $learner->public_id))->assertOk();
        $json = $response->json();

        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('Export Child', $json['child']['display_name']);
        $this->assertSame(2, $json['guardians_on_record']);
        $this->assertCount(1, $json['school_enrolments']);
        $this->assertCount(1, $json['consents']);
        $this->assertSame('Fictional activity', $json['practice'][0]['activity']);
        $this->assertSame([4, 3], [$json['practice'][0]['questions'], $json['practice'][0]['correct']]);
    }

    public function test_other_adults_and_internal_identifiers_are_not_in_the_file(): void
    {
        [$guardian, $learner] = $this->childWithHistory();

        $body = (string) $this->confirmed($guardian)->get(route('people.child.export', $learner->public_id))->getContent();

        $this->assertStringNotContainsString('Second Grown-up', $body);
        $this->assertStringNotContainsString($guardian->email, $body);
        $this->assertStringNotContainsString($learner->public_id, $body);
        $this->assertStringNotContainsString('"id"', $body);
        $this->assertStringNotContainsString('ip_hash', $body);
    }

    public function test_only_an_active_guardian_can_download_and_it_asks_for_the_password_first(): void
    {
        [$guardian, $learner] = $this->childWithHistory();
        $url = route('people.child.export', $learner->public_id);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($guardian)->get($url)->assertRedirect(route('password.confirm'));
        $this->confirmed(User::factory()->create())->get($url)->assertNotFound();

        Guardianship::query()->where('user_id', $guardian->id)->update(['status' => 'revoked']);
        $this->confirmed($guardian)->get($url)->assertNotFound();
    }

    public function test_each_download_is_audited_without_personal_data(): void
    {
        [$guardian, $learner] = $this->childWithHistory();

        $this->confirmed($guardian)->get(route('people.child.export', $learner->public_id))->assertOk();

        $log = AuditLog::query()->where('action', 'learner.exported')->firstOrFail();
        $this->assertSame($guardian->id, $log->actor_user_id);
        $this->assertSame($learner->id, $log->learner_id);
        $this->assertStringNotContainsString('Export Child', json_encode($log->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_the_child_page_offers_the_download_to_guardians_only(): void
    {
        [$guardian, $learner] = $this->childWithHistory();

        $this->confirmed($guardian)->get(route('people.child', $learner->public_id))->assertOk()->assertSee('Download everything held about my child');
    }
}
