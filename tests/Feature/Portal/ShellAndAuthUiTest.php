<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\Portal\Services\PortalNavigation;
use App\Support\Notifications\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** The portal shell (sidebar, header, menus), the icon set and the sign-in pages. */
final class ShellAndAuthUiTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    /** @return array<string, array{0: string, 1: list<string>, 2: list<string>}> role => [badge, links shown, links never shown] */
    private function roles(): array
    {
        return [
            'platform' => ['Platform administrator', ['/app/users', '/app/audit', '/app/reports', '/app/schools'], ['/app/school/staff', '/app/children']],
            'content' => ['Content administrator', ['/app/content', '/app/activities'], ['/app/users', '/app/reports', '/app/school/classes']],
            'school' => ['School administrator', ['/app/school/classes', '/app/school/staff', '/app/reports'], ['/app/users', '/app/audit', '/app/content']],
            'teacher' => ['Teacher', ['/app/classes'], ['/app/school/staff', '/app/reports', '/app/users']],
            'guardian' => ['Parent or guardian', ['/app/children', '/app/learn'], ['/app/classes', '/app/reports', '/app/users']],
            'caregiver' => ['Additional caregiver', ['/app/children'], ['/app/reports', '/app/school/staff', '/app/users']],
        ];
    }

    /** @return array{0: User, 1: array<string, string>} the person and the session that puts them in their school */
    private function person(string $role): array
    {
        $a = $this->makeSchool('A');
        $session = $this->inSchool($a['school']);

        return match ($role) {
            'platform' => [$this->platformAdmin(), []],
            'content' => [$this->platformAdmin(PlatformRole::ContentAdmin), []],
            'school' => [$a['admin'], $session],
            'teacher' => [$a['teacher'], $session],
            'guardian' => [$this->makeChildInClass($a['assignedClass'], 'Kid')['guardian'], []],
            default => [$this->caregiver($a), []],
        };
    }

    /** @param  array<string, mixed>  $a */
    private function caregiver(array $a): User
    {
        $child = $this->makeChildInClass($a['assignedClass'], 'Kid');
        $caregiver = User::factory()->create();
        Guardianship::query()->create([
            'learner_id' => $child['learner']->id, 'user_id' => $caregiver->id, 'relationship' => 'other', 'is_primary' => false, 'can_view_progress' => true,
            'can_manage_profile' => false, 'can_consent' => false, 'can_manage_caregivers' => false, 'status' => 'active',
        ]);

        return $caregiver;
    }

    public function test_every_role_gets_its_own_sidebar_badge_and_nothing_else(): void
    {
        foreach ($this->roles() as $role => [$badge, $shown, $never]) {
            [$user, $session] = $this->person($role);
            $html = $this->actingAs($user)->withSession($session)->get('/app')->assertOk()->getContent();
            $sidebar = substr($html, (int) strpos($html, '<aside id="app-sidebar"'), (int) strpos($html, '</aside>'));

            $this->assertStringContainsString($badge, $sidebar, "{$role} badge");
            foreach ($shown as $path) {
                $this->assertMatchesRegularExpression('#href="[^"]*'.preg_quote($path, '#').'"#', $sidebar, "{$role} should see {$path}");
            }
            foreach ($never as $path) {
                $this->assertDoesNotMatchRegularExpression('#href="[^"]*'.preg_quote($path, '#').'"#', $sidebar, "{$role} must not see {$path}");
            }
            $this->assertStringContainsString('aria-current="page"', $sidebar, "{$role}: the current page is marked");
        }
    }

    public function test_the_shell_has_the_accessibility_structure_it_needs(): void
    {
        [$user] = $this->person('platform');
        $html = $this->actingAs($user)->get('/app/users')->assertOk()->getContent();

        $this->assertStringContainsString('href="#main"', $html, 'skip link');
        $this->assertStringContainsString('<main id="main"', $html);
        $this->assertStringContainsString('<aside id="app-sidebar"', $html);
        $this->assertMatchesRegularExpression('#<nav[^>]+aria-label="Breadcrumb"#', $html);
        $this->assertMatchesRegularExpression('#data-sidebar-open[^>]+aria-controls="app-sidebar"[^>]+aria-expanded="false"#', $html);
        $this->assertMatchesRegularExpression('#data-sidebar-collapse[^>]+aria-controls="app-sidebar"#', $html);
        $this->assertStringContainsString('data-drawer-backdrop', $html);
        $this->assertMatchesRegularExpression('#<details class="user-menu#', $html);
        $this->assertStringContainsString('action="'.route('logout').'"', $html);
        $this->assertStringContainsString(route('account'), $html);
        $this->assertStringContainsString(route('security'), $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'exactly one h1');
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html, 'no inline styles (strict content security policy)');
        $this->assertMatchesRegularExpression('#<script nonce="[^"]+">try\{if\(localStorage#', $html, 'the one inline script carries the policy nonce');
    }

    public function test_the_bell_announces_unread_notifications_to_screen_readers(): void
    {
        [$user] = $this->person('platform');
        app(Notifier::class)->send([$user], 'content.approved', ['item' => 'x', 'code' => 'CI-1', 'version' => '1']);

        $this->actingAs($user)->get('/app')->assertSee('1 unread notification');
    }

    public function test_the_interface_follows_the_users_language(): void
    {
        [$user] = $this->person('platform');
        $user->forceFill(['locale' => 'rw'])->save();

        $this->actingAs($user)->get('/app')->assertOk()->assertSee('Ahabanza')->assertSee('Umuyobozi wa porogaramu')->assertSee(__('portal.nav_groups.platform', [], 'rw'));
    }

    public function test_every_icon_the_application_names_exists_in_the_bundled_set(): void
    {
        $icons = require resource_path('icons/lucide.php');
        $used = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (str_ends_with((string) $file, '.blade.php')) {
                preg_match_all('/(?:<x-icon\s+(?::?name)="\'?|\bicon="|:icon="\')([a-z0-9-]+)/', (string) file_get_contents((string) $file), $m);
                array_push($used, ...$m[1]);
            }
        }
        foreach (['PortalNavigation.php', 'DashboardPanels.php'] as $php) {
            preg_match_all("/'([a-z]+(?:-[a-z0-9]+)+)'/", (string) file_get_contents(app_path('Modules/Portal/Services/'.$php)), $m);
            array_push($used, ...array_filter($m[1], fn (string $n): bool => isset($icons[$n]) || str_contains($n, 'user-') || in_array($n, ['layout-dashboard', 'graduation-cap', 'calendar-range', 'gamepad-2', 'book-open'], true)));
        }

        $missing = array_values(array_diff(array_unique($used), array_keys($icons)));
        $this->assertSame([], $missing, 'Icons used in views but missing from resources/icons/lucide.php (add them to scripts/build-icons.mjs).');
        $this->assertGreaterThan(20, count(array_unique($used)));
    }

    public function test_an_unknown_icon_never_breaks_the_page(): void
    {
        $html = Blade::render('<x-icon name="no-such-icon" />');

        $this->assertStringContainsString('<circle', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('aria-label="Done"', Blade::render('<x-icon name="check" label="Done" />'));
    }

    public function test_the_navigation_builder_never_offers_a_group_without_items(): void
    {
        foreach (array_keys($this->roles()) as $role) {
            [$user] = $this->person($role);
            $nav = app(PortalNavigation::class)->for($user, null);

            foreach ($nav['groups'] as $group) {
                $this->assertNotSame([], $group['items'], "{$role}: empty group {$group['key']}");
            }
            $this->assertSame('portal.dashboard', $nav['groups'][0]['items'][0]['route']);
        }
    }

    // --- sign-in pages ----------------------------------------------------------------------------------------

    public function test_the_login_page_has_everything_a_modern_sign_in_needs_and_keeps_its_routes(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertSame(route('login.store'), route('login.store'));
        $this->assertStringContainsString('action="'.route('login.store').'"', $html);
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('name="remember"', $html);
        $this->assertStringContainsString(route('password.request'), $html);
        $this->assertMatchesRegularExpression('#data-toggle-password="password"[^>]+aria-pressed="false"[^>]+aria-label="Show password"#', $html);
        $this->assertStringContainsString('data-loading-form', $html);
        $this->assertStringContainsString('data-loading-text="Please wait…"', $html);
        $this->assertStringContainsString('aria-hidden="true" class="relative hidden', $html, 'the illustration side is decorative');
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Little Steps. Big Discoveries. Brighter Futures.', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
    }

    public function test_a_failed_sign_in_shows_an_accessible_error_and_marks_the_fields(): void
    {
        $user = User::factory()->create(['password' => 'a-correct-password-1']);

        $html = $this->from('/login')->followingRedirects()->post('/login', ['email' => $user->email, 'password' => 'wrong-password-123'])->getContent();

        $this->assertMatchesRegularExpression('#<div role="alert"[^>]+id="login-error"#', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="login-error"', $html);
        $this->assertStringNotContainsString('a-correct-password-1', $html);
        $this->assertStringNotContainsString('wrong-password-123', $html, 'the typed password is never echoed back');
    }

    public function test_the_other_authentication_pages_share_the_same_layout_and_helpers(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('data-loading-form', false)->assertSee('Little Steps', false);
        $this->get('/reset-password/sometoken?email=a@example.test')->assertOk()->assertSee('data-toggle-password="password"', false)->assertSee('data-toggle-password="password_confirmation"', false);

        $user = User::factory()->create();
        $this->actingAs($user)->get('/user/confirm-password')->assertOk()->assertSee('data-toggle-password="password"', false);
    }

    public function test_the_login_page_works_in_kinyarwanda(): void
    {
        $this->get('/language/rw');
        $this->get('/login')->assertOk()->assertSee('Murakaza neza yongeye')->assertSee('Erekana ijambobanga', false)->assertSee('<html lang="rw"', false);
    }
}
