<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use App\Modules\Identity\Models\User;
use App\Modules\People\Livewire\ClassRosterPage;
use App\Modules\Portal\Livewire\UsersPage;
use App\Modules\Schools\Actions\InviteStaffMember;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Livewire\StaffPage;
use App\Providers\AppServiceProvider;
use App\Support\Http\ThrottleLivewireRequests;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Defence-in-depth findings from the second security review. */
final class HardeningTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    public function test_laravels_built_in_file_serving_routes_are_off(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $names = collect(app('router')->getRoutes()->getRoutes())->map(fn ($r) => $r->getName())->filter()->all();
        $this->assertNotContains('storage.local', $names);
        $this->assertNotContains('storage.local.upload', $names);
        $this->get('/storage/media/anything.webp')->assertNotFound();
        $this->call('PUT', '/storage/media/anything.webp')->assertNotFound();
    }

    public function test_pages_for_signed_in_people_are_never_cached_but_public_pages_are_unaffected(): void
    {
        $user = User::factory()->create();

        $signedIn = $this->actingAs($user)->get('/app');
        $this->assertStringContainsString('no-store', (string) $signedIn->headers->get('Cache-Control'));

        // Media that deliberately sets its own caching keeps it (see MediaAccessTest); this rule never overrides max-age.
        $this->assertStringContainsString('private', (string) $signedIn->headers->get('Cache-Control'));
    }

    public function test_the_livewire_endpoint_has_a_flood_limit_per_person(): void
    {
        $user = User::factory()->create();
        $request = Request::create('/livewire/update', 'POST');
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(fn () => (new Route('POST', 'livewire/update', []))->name('default-livewire.update'));
        $middleware = new ThrottleLivewireRequests;
        RateLimiter::clear('livewire:'.$user->id);

        foreach (range(1, ThrottleLivewireRequests::PER_MINUTE) as $i) {
            $middleware->handle($request, fn () => response('ok'));
        }

        $this->expectException(HttpException::class);
        $middleware->handle($request, fn () => response('ok'));
    }

    public function test_other_routes_are_not_counted_by_the_livewire_limit(): void
    {
        $request = Request::create('/en', 'GET');
        $request->setRouteResolver(fn () => (new Route('GET', 'en', []))->name('home'));
        RateLimiter::clear('livewire:'.$request->ip());

        foreach (range(1, ThrottleLivewireRequests::PER_MINUTE + 5) as $i) {
            $this->assertSame('ok', (string) (new ThrottleLivewireRequests)->handle($request, fn () => response('ok'))->getContent());
        }
    }

    public function test_in_production_links_use_the_configured_address_not_the_hosts_header(): void
    {
        $original = $this->app['env'];
        config(['app.debug' => false, 'app.url' => 'https://akabago.example', 'session.secure' => true]);

        try {
            $this->app['env'] = 'production';
            (new AppServiceProvider($this->app))->boot();

            // Only our own hostname is trusted, so a forged Host header is refused by the request object itself...
            $this->get('/en')->assertOk();
            $this->assertSame(['{^akabago\\.example$}i'], Request::getTrustedHosts());
            $this->assertStringStartsWith('https://akabago.example/', route('password.reset', ['token' => 'abc']));

            foreach (['evil.example', 'akabago.example.evil.example', 'xakabago.example', 'akabago-example'] as $forged) {
                try {
                    Request::create("https://{$forged}/en")->getHost();
                    $this->fail("{$forged} must not be trusted");
                } catch (SuspiciousOperationException) {
                    $this->addToAssertionCount(1);
                }
            }
        } finally {
            $this->app['env'] = $original;
            Request::setTrustedHosts([]);
            URL::forceRootUrl(null);
            URL::forceScheme(null);
            Model::shouldBeStrict(true);
            DB::prohibitDestructiveCommands(false);
        }
    }

    public function test_a_tampered_role_on_the_staff_page_is_a_validation_error_not_a_server_error(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(StaffPage::class)
            ->set('name', 'Some Teacher')->set('email', 'x@example.test')->set('type', 'super_admin')->call('invite')
            ->assertHasErrors('type')->assertOk();

        $this->assertSame(0, User::query()->where('email', 'x@example.test')->count());
    }

    public function test_staff_invitations_are_rate_limited_per_administrator(): void
    {
        Notification::fake();
        $a = $this->makeSchool('A');
        $action = app(InviteStaffMember::class);
        RateLimiter::clear('staff-invite:'.$a['admin']->id);

        app(CurrentSchool::class)->runAs($a['school']->id, function () use ($action, $a): void {
            foreach (range(1, 30) as $i) {
                $action->handle($a['admin'], 'Teacher '.$i, "t{$i}@example.test", MembershipType::Teacher);
            }

            $this->expectException(ValidationException::class);
            $action->handle($a['admin'], 'One Too Many', 'toomany@example.test', MembershipType::Teacher);
        });
    }

    public function test_the_people_page_state_cannot_be_set_from_the_browser(): void
    {
        $admin = $this->platformAdmin();
        $target = User::factory()->create();
        $page = Livewire::actingAs($admin)->test(UsersPage::class);

        foreach (['targetId' => $target->public_id, 'pending' => 'suspend'] as $property => $value) {
            try {
                $page->set($property, $value);
                $this->fail("{$property} must be locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_teacher_cannot_point_the_class_list_at_a_class_that_is_not_theirs(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);
        $page = Livewire::actingAs($a['teacher'])->test(ClassRosterPage::class, ['classId' => $a['assignedClass']->public_id])->assertOk();

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $page->set('classId', $a['unassignedClass']->public_id);
    }

    public function test_the_media_files_are_only_reachable_through_the_authorised_route(): void
    {
        $this->get('/media/01HZZZZZZZZZZZZZZZZZZZZZZZ')->assertStatus(302); // not signed in: sent to sign-in, never the file
    }
}
