<?php

declare(strict_types=1);

namespace Tests\Feature\Demo;

use App\Modules\Activities\Actions\LearnerModeActions;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Activities\Models\ActivityTranslation;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\LearnerMode;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Learner;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\ActiveSchoolResolver;
use Database\Seeders\Demo\DemoDirectory as D;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Every demo role, end to end: it can sign in with ITS credentials, lands on the right home page, sees only the
 * navigation it should, can open every link it is shown, is refused everything else, and cannot see the other school.
 */
final class DemoEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        (new DemoSeeder)->run();
    }

    private function user(string $key): User
    {
        return User::query()->where('email', D::email($key))->firstOrFail();
    }

    /** Acts as the demo person, in their school (if any), exactly as the portal resolves it. */
    private function as(string $key): static
    {
        $user = $this->user($key);
        $school = School::query()->whereIn('id', $user->hasMany(SchoolMembership::class)->select('school_id'))->orderBy('id')->first();

        return $this->actingAs($user)->withSession($school === null ? [] : [ActiveSchoolResolver::SESSION_KEY => $school->public_id]);
    }

    private function classId(string $name): string
    {
        return (string) SchoolClass::query()->withoutGlobalScopes()->where('name', $name)->value('public_id');
    }

    private function childId(string $nickname): string
    {
        return (string) Learner::query()->where('display_name', $nickname)->value('public_id');
    }

    /**
     * @param  TestResponse<Response>  $dashboard
     * @return list<string> the app links shown in the portal menu
     */
    private function menu(TestResponse $dashboard): array
    {
        $html = $dashboard->getContent();
        $header = substr($html, 0, (int) strpos($html, '<main'));
        preg_match_all('#href="(http[^"]*?/app(?:/[^"]*)?)"#', $header, $m);

        return array_values(array_unique($m[1]));
    }

    public function test_every_demo_account_signs_in_with_its_own_password_and_only_that(): void
    {
        foreach (array_keys(D::accounts()) as $key) {
            if ($key === 'a.guardian.suspended') {
                continue;
            }

            $this->post('/login', ['email' => D::email($key), 'password' => D::password($key)])->assertRedirect('/app');
            $this->assertAuthenticatedAs($this->user($key));
            $this->post('/logout');
            $this->assertGuest();
        }

        // one account's password never opens another's, and the shared old demo password is not accepted
        $this->from('/login')->post('/login', ['email' => D::email('a.admin'), 'password' => D::password('b.admin')])->assertSessionHasErrors('email');
        $this->from('/login')->post('/login', ['email' => D::email('a.admin'), 'password' => 'demo-password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboards_show_colour_and_real_charts_where_they_help(): void
    {
        // platform: a donut, two trends; every chart has a text alternative
        $page = $this->as('super')->get('/app')->assertOk();
        $page->assertSee('Who uses AkabaGO')->assertSee('Learners joining a class, by month')->assertSee('Activity in the audit trail, last 7 days');
        $this->assertGreaterThanOrEqual(2, substr_count((string) $page->getContent(), 'role="img"'));
        $this->assertStringContainsString('class="hero hero-brand', (string) $page->getContent());
        $this->assertStringContainsString('<path d=', (string) $page->getContent());

        // school administrator: invitations donut and the monthly trend
        $this->as('a.admin')->get('/app')->assertOk()->assertSee('Invitations to families')->assertSee('Learners joining a class, by month');

        // content team: stage donut and publishing trend
        $this->as('author')->get('/app')->assertOk()->assertSee('Content by stage')->assertSee('Items published, by month');

        // teacher: class split. Charts show only counts, never any child's results.
        $this->as('a.teacher1')->get('/app')->assertOk()->assertSee('Learners by class')->assertDontSee('Practice sessions');

        // the sidebar is coloured: a dark shell with a tinted icon tile per item
        $this->assertStringContainsString('nav-icon', (string) $this->as('a.admin')->get('/app')->getContent());
    }

    public function test_the_suspended_demo_account_cannot_sign_in(): void
    {
        $this->from('/login')->post('/login', ['email' => D::email('a.guardian.suspended'), 'password' => D::password('a.guardian.suspended')])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_each_role_lands_on_the_right_home_page(): void
    {
        $expect = [
            'super' => ['Active schools', 'Suspended accounts'], 'platform' => ['Active schools'],
            'author' => ['Waiting for review', 'Drafts'], 'reviewer' => ['Waiting for review'],
            'a.admin' => ['Your school', 'Setting up'], 'b.admin' => ['Your school'],
            'a.teacher1' => ['Your classes', 'Sunflowers (demo)'], 'a.teacher2' => ['Your classes', 'Hummingbirds (demo)'],
            'b.teacher1' => ['Your classes', 'Lakeside (demo)'], 'b.teacher2' => ['Your classes', 'Hilltop (demo)'],
            'a.guardian1' => ['Your children', 'Keza', 'Gaju'], 'b.guardian2' => ['Your children', 'Aimé'],
            'a.caregiver1' => ['Your children', 'Keza'], 'a.caregiver.paused' => ['Your access to one child is paused'],
            // these three accounts have Kinyarwanda saved as their language, so their pages are in Kinyarwanda
            'a.guardian2' => [__('portal.home.guardian.title', [], 'rw'), 'Ineza'],
            'b.guardian1' => [__('portal.home.guardian.title', [], 'rw'), 'Teta', 'Niyo'],
            'b.caregiver1' => [__('portal.home.guardian.title', [], 'rw'), 'Teta'],
            'multi' => ['Your classes', 'Hummingbirds (demo)', 'Your children', 'Dusabe'],
        ];

        foreach ($expect as $key => $texts) {
            $page = $this->as($key)->get('/app')->assertOk();
            foreach ($texts as $text) {
                $page->assertSee($text, false);
            }
        }

        // and not the other roles' panels
        $this->as('a.guardian1')->get('/app')->assertDontSee('Your classes')->assertDontSee('Your school')->assertDontSee('Active schools');
        $this->as('a.teacher1')->get('/app')->assertDontSee('Your children')->assertDontSee('Setting up');
        $this->as('a.admin')->get('/app')->assertDontSee('Active schools')->assertDontSee('Your children');
    }

    public function test_every_role_sees_the_menu_it_should_and_can_open_every_link_in_it(): void
    {
        $must = [
            'super' => ['/app/users', '/app/audit', '/app/reports', '/app/schools', '/app/content', '/app/account', '/app/security'],
            'platform' => ['/app/users', '/app/audit', '/app/reports', '/app/schools'],
            'author' => ['/app/content', '/app/activities', '/app/languages', '/app/curriculum'],
            'a.admin' => ['/app/school/classes', '/app/school/staff', '/app/school/years', '/app/reports'],
            'a.teacher1' => ['/app/classes'],
            'a.guardian1' => ['/app/children', '/app/learn'],
            'a.caregiver1' => ['/app/children', '/app/learn'],
            'multi' => ['/app/classes', '/app/children'],
        ];
        $never = [
            'a.guardian1' => ['/app/users', '/app/audit', '/app/reports', '/app/school/staff', '/app/school/classes', '/app/content', '/app/schools'],
            'a.teacher1' => ['/app/users', '/app/audit', '/app/reports', '/app/school/staff', '/app/content', '/app/schools'],
            'a.admin' => ['/app/users', '/app/audit', '/app/content', '/app/schools'],
            'author' => ['/app/users', '/app/audit', '/app/reports', '/app/school/staff', '/app/school/classes'],
        ];

        foreach (array_keys(D::accounts()) as $key) {
            if (in_array($key, ['a.guardian.suspended'], true)) {
                continue;
            }

            $links = $this->menu($this->as($key)->get('/app')->assertOk());
            $paths = array_map(fn (string $u): string => (string) parse_url($u, PHP_URL_PATH), $links);

            foreach ($must[$key] ?? [] as $expected) {
                $this->assertContains($expected, $paths, "{$key} should see {$expected}");
            }
            foreach ($never[$key] ?? [] as $forbidden) {
                $this->assertNotContains($forbidden, $paths, "{$key} must not be offered {$forbidden}");
            }
            $this->assertContains('/app/account', $paths, "{$key} always has an Account page");

            foreach ($links as $link) {
                $this->assertSame(200, $this->as($key)->get($link)->getStatusCode(), "{$key} could not open {$link}");
            }
        }
    }

    public function test_pages_for_other_roles_are_refused(): void
    {
        $platformOnly = ['/app/users', '/app/audit'];
        foreach (['a.admin', 'a.teacher1', 'a.guardian1', 'a.caregiver1', 'author', 'b.admin'] as $key) {
            foreach ($platformOnly as $url) {
                $this->as($key)->get($url)->assertForbidden();
            }
        }

        foreach (['a.teacher1', 'a.guardian1', 'a.caregiver1', 'author', 'multi'] as $key) {
            $this->as($key)->get('/app/reports')->assertForbidden();
            $this->as($key)->get('/app/reports/export/platform')->assertForbidden();
            $this->as($key)->get('/app/reports/export/school')->assertForbidden();
        }

        foreach (['a.teacher1', 'a.guardian1', 'author'] as $key) {
            $this->as($key)->get('/app/school/staff')->assertForbidden();
        }

        $this->as('a.admin')->get('/app/reports/export/platform')->assertForbidden();
        $this->as('platform')->get('/app/reports/export/platform')->assertOk();
    }

    public function test_school_a_and_school_b_cannot_see_each_other(): void
    {
        // administrators
        $this->as('a.admin')->get('/app/school/classes')->assertOk()->assertSee('Sunflowers (demo)')->assertDontSee('Lakeside (demo)')->assertDontSee('Hilltop (demo)');
        $this->as('a.admin')->get('/app/school/staff')->assertOk()->assertSee('Eric Habimana')->assertDontSee('Diane Uwera')->assertDontSee('Samuel Rugamba');
        $this->as('a.admin')->get('/app/reports')->assertOk()->assertSee('DEMO Inyange Nursery School')->assertDontSee('DEMO Umurava Primary School')->assertDontSee('Lakeside');
        $this->as('b.admin')->get('/app/reports')->assertOk()->assertSee('DEMO Umurava Primary School')->assertDontSee('DEMO Inyange Nursery School')->assertDontSee('Sunflowers');
        $this->as('a.admin')->get('/app/school/classes/'.$this->classId('Lakeside (demo)'))->assertStatus(404);
        $this->as('b.admin')->get('/app/school/classes/'.$this->classId('Sunflowers (demo)'))->assertStatus(404);

        // teachers: only their own class, never a colleague's, never the other school's
        $this->as('a.teacher1')->get('/app/school/classes/'.$this->classId('Sunflowers (demo)'))->assertOk()->assertSee('Keza')->assertSee('Ineza')->assertDontSee('Gaju')->assertDontSee('Tito');
        foreach (['Hummingbirds (demo)', 'Lakeside (demo)', 'Hilltop (demo)'] as $other) {
            $this->assertContains($this->as('a.teacher1')->get('/app/school/classes/'.$this->classId($other))->getStatusCode(), [403, 404], "a.teacher1 opened {$other}");
        }
        $this->as('a.teacher1')->get('/app/classes')->assertOk()->assertSee('Sunflowers (demo)')->assertDontSee('Hummingbirds (demo)');

        // guardians: only their own children
        $this->as('a.guardian1')->get('/app/children')->assertOk()->assertSee('Keza')->assertSee('Gaju')->assertDontSee('Ineza')->assertDontSee('Tito')->assertDontSee('Teta');
        foreach (['Ineza', 'Tito', 'Teta', 'Niyo', 'Aimé'] as $notMine) {
            $this->as('a.guardian1')->get('/app/children/'.$this->childId($notMine))->assertNotFound();
        }
        $this->as('b.guardian1')->get('/app/children/'.$this->childId('Keza'))->assertNotFound();

        // a teacher of School A who is also a parent at School B reaches B only as a parent
        $this->as('multi')->get('/app/children/'.$this->childId('Dusabe'))->assertOk();
        $this->assertContains($this->as('multi')->get('/app/school/classes/'.$this->classId('Hilltop (demo)'))->getStatusCode(), [403, 404]);
        $this->as('multi')->get('/app/school/classes/'.$this->classId('Hummingbirds (demo)'))->assertOk()->assertSee('Gaju')->assertDontSee('Dusabe');

        // the platform sees counts for both, and never a child
        $this->as('platform')->get('/app/reports')->assertOk()->assertSee('DEMO Inyange Nursery School')->assertSee('DEMO Umurava Primary School')
            ->assertDontSee('Keza')->assertDontSee('Teta');
    }

    public function test_content_administrators_have_no_access_to_schools_or_children(): void
    {
        foreach (['author', 'reviewer'] as $key) {
            $this->as($key)->get('/app/children')->assertOk()->assertDontSee('Keza')->assertDontSee('Teta');
            $this->as($key)->get('/app/children/'.$this->childId('Keza'))->assertNotFound();
            $this->assertContains($this->as($key)->get('/app/school/classes/'.$this->classId('Sunflowers (demo)'))->getStatusCode(), [302, 403, 404]);
        }
    }

    public function test_caregivers_have_limited_access_and_a_paused_caregiver_has_none(): void
    {
        $keza = $this->childId('Keza');

        $page = $this->as('a.caregiver1')->get('/app/children/'.$keza)->assertOk()->assertSee('Keza');
        $page->assertDontSee('Download everything')->assertDontSee('Delete this profile')->assertDontSee('Withdraw my agreement')->assertDontSee('Correct these details')->assertDontSee('What you agreed to');
        $page->assertSee('Stop helping with this child');
        $this->as('a.caregiver1')->get('/app/children/'.$this->childId('Gaju'))->assertNotFound();
        $this->as('a.caregiver1')->get('/app/children/'.$keza.'/export')->assertRedirect(); // needs a password first, and would be refused after it (CaregiversTest)

        // the primary guardian sees the whole picture
        $this->as('a.guardian1')->get('/app/children/'.$keza)->assertOk()->assertSee('Download everything')->assertSee('What you agreed to')->assertSee('Grace Mukeshimana');

        // paused: the primary guardian's account is suspended
        $this->as('a.caregiver.paused')->get('/app/children')->assertOk()->assertSee('Your access to one child is paused')->assertDontSee('Tito');
        $this->as('a.caregiver.paused')->get('/app/children/'.$this->childId('Tito'))->assertNotFound();
        $this->as('a.caregiver.paused')->get('/app/learn')->assertOk()->assertDontSee('Tito');
    }

    public function test_the_demo_activities_work_for_a_child_end_to_end_and_the_history_stays_in_the_family(): void
    {
        $guardian = $this->user('a.guardian1');
        $keza = Learner::query()->where('display_name', 'Keza')->firstOrFail();

        // learner mode needs the adult's PIN, and the wrong one is refused
        $modes = app(LearnerModeActions::class);
        $this->actingAs($guardian);
        $modes->enter($guardian, $keza->public_id, 'en');
        $wrong = D::pin('a.guardian1') === '0000' ? '1111' : '0000';
        $this->from('/learn/grown-ups')->post('/learn/grown-ups', ['pin' => $wrong])->assertSessionHasErrors('pin');
        $this->assertTrue(app(LearnerMode::class)->active(), 'A wrong PIN must not leave learner mode.');

        // play the demo "Farm and home words" picture activity
        $this->get('/learn')->assertOk()->assertSee('Farm and home words (demo)');
        $version = ActivityVersion::query()->whereIn('id', ActivityTranslation::query()->where('title', 'Farm and home words (demo)')->select('activity_version_id'))->firstOrFail();
        $activity = Activity::query()->findOrFail($version->activity_id);
        $this->get('/learn/activity/'.$activity->public_id)->assertOk();

        $items = $version->items()->orderBy('sequence')->pluck('content_item_id')->all();
        $before = ActivityAttempt::query()->where('learner_id', $keza->id)->count();
        $this->postJson('/learn/attempts', [
            'client_uuid' => (string) Str::uuid(), 'activity' => $activity->public_id, 'version' => $version->version_no, 'outcome' => 'completed', 'duration_seconds' => 55,
            'responses' => collect($items)->take(3)->values()->map(fn (int $id, int $n): array => ['sequence' => $n + 1, 'target' => $id, 'chosen' => $id, 'tries' => 1])->all(),
        ])->assertCreated();
        $this->assertSame($before + 1, ActivityAttempt::query()->where('learner_id', $keza->id)->count());

        // the right PIN leaves learner mode
        $this->post('/learn/grown-ups', ['pin' => D::pin('a.guardian1')])->assertRedirect();
        $this->assertFalse(app(LearnerMode::class)->active(), 'The right PIN leaves learner mode.');

        // practice history is visible to the child's guardian and caregiver, and to nobody else
        $this->as('a.guardian1')->get('/app/children/'.$keza->public_id)->assertSee('Played');
        $this->as('a.caregiver1')->get('/app/children/'.$keza->public_id)->assertSee('Played');
        foreach (['b.guardian1', 'a.guardian2', 'a.teacher1', 'a.admin', 'platform'] as $key) {
            $this->as($key)->get('/app/children/'.$keza->public_id)->assertNotFound();
        }
        $this->assertSame(0, ActivityAttempt::query()->where('learner_id', Learner::query()->where('display_name', 'Teta')->value('id'))->where('client_uuid', 'like', 'zzz%')->count());
    }

    public function test_the_demo_invitation_links_work_for_new_people(): void
    {
        $this->get('/invitation/'.D::token('guardian-invitation'))->assertOk()->assertSee('DEMO Inyange Nursery School')->assertSee('Sunflowers (demo)');
        $this->get('/caregiver-invitation/'.D::token('caregiver-invitation'))->assertOk()->assertSee('Jean Bosco Niyonzima (demo)')->assertDontSee('Gaju');
        $this->get('/invitation/'.str_repeat('a', 64))->assertOk()->assertSee('cannot be used');
    }

    public function test_notifications_are_in_place_for_the_right_people(): void
    {
        $this->as('a.teacher2')->get('/app/notifications')->assertOk()->assertSee('You were assigned to the class Hummingbirds (demo)');
        $this->as('a.admin')->get('/app/notifications')->assertOk()->assertSee('A guardian has enrolled a child in the class');
        $this->as('reviewer')->get('/app/notifications')->assertOk()->assertSee('is waiting for review');
        $this->as('a.guardian1')->get('/app/notifications')->assertOk()->assertSee('accepted your invitation')->assertDontSee('Keza');
        $this->as('b.guardian1')->get('/app/notifications')->assertOk()->assertDontSee('Grace Mukeshimana');
        $this->as('a.teacher2')->get('/app')->assertSee('1 unread notification');
    }
}
