<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\ActivateLearner;
use App\Modules\Portal\Livewire\NotificationsPage;
use App\Modules\Schools\Actions\AssignTeacherToClass;
use App\Support\Notifications\InAppNotification;
use App\Support\Notifications\Notifier;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BuildsContent;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** In-app notifications: raised by real events, private to the recipient, and free of child data. */
final class NotificationsTest extends TestCase
{
    use BuildsContent, BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
        $this->seedConsentReference();
    }

    /** @return list<string> */
    private function kinds(User $user): array
    {
        return $user->notifications()->get()->map(fn (DatabaseNotification $n) => (string) $n->data['kind'])->all();
    }

    public function test_the_notifier_rejects_unknown_kinds_trims_parameters_and_never_notifies_twice(): void
    {
        $user = User::factory()->create();
        $notifier = app(Notifier::class);

        $notifier->send([$user], 'made.up.kind', ['x' => 'y']);
        $this->assertSame(0, $user->notifications()->count());

        $notifier->send([$user, $user], 'class.teacher_assigned', ['name' => str_repeat('x', 500), 'class' => 'abc']);
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(200, mb_strlen($user->notifications()->firstOrFail()->data['params']['name']));
    }

    public function test_submitting_content_notifies_possible_reviewers_but_not_the_people_who_wrote_it(): void
    {
        [$item, $version, $author] = $this->draftItem();
        $reviewer = $this->author();
        $platformAdmin = $this->platformAdmin();

        app(AdvanceContentVersion::class)->submit($author, $version);

        $this->assertSame(['content.review_requested'], $this->kinds($reviewer));
        $this->assertSame([], $this->kinds($author), 'The author cannot approve, so is not asked.');
        $this->assertSame([], $this->kinds($platformAdmin), 'Platform administrators cannot review content.');
        $this->assertSame($item->public_id, $reviewer->notifications()->firstOrFail()->data['params']['item']);
    }

    public function test_approval_and_return_tell_the_author_and_not_the_actor(): void
    {
        [$item, $version, $author] = $this->draftItem();
        $reviewer = $this->author();
        $flow = app(AdvanceContentVersion::class);

        $flow->submit($author, $version);
        $flow->reviewTranslation($reviewer, $version->fresh()->translations->first());
        $flow->approve($reviewer, $version->fresh());
        $this->assertSame(['content.approved'], $this->kinds($author));
        $this->assertNotContains('content.approved', $this->kinds($reviewer));

        $flow->returnToDraft($reviewer, $version->fresh());
        $kinds = $this->kinds($author);
        sort($kinds);
        $this->assertSame(['content.approved', 'content.returned'], $kinds);
    }

    public function test_assigning_a_teacher_notifies_that_teacher_only(): void
    {
        $a = $this->makeSchool('A');

        app(CurrentSchool::class)->runAs($a['school']->id, fn () => app(AssignTeacherToClass::class)->handle($a['admin'], $a['unassignedClass'], $a['teacherMembership']->id));

        $this->assertSame(['class.teacher_assigned'], $this->kinds($a['teacher']));
        $this->assertSame($a['unassignedClass']->name, $a['teacher']->notifications()->firstOrFail()->data['params']['name']);
        $this->assertSame([], $this->kinds($a['admin']));
        $this->assertSame([], $this->kinds($a['otherTeacher']));
    }

    public function test_a_guardian_enrolling_notifies_school_admins_with_the_class_but_never_the_childs_name(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test'); // this helper fakes notifications
        $guardian = User::factory()->create();

        app(ActivateLearner::class)->handle($guardian, $token, $this->validActivation(['display_name' => 'Secret Childname']));

        Notification::assertSentTo($a['admin'], InAppNotification::class, function (InAppNotification $n) use ($a): bool {
            $data = $n->toDatabase($a['admin']);

            return $data['kind'] === 'school.guardian_enrolled'
                && $data['params']['name'] === $a['assignedClass']->name
                && ! str_contains(json_encode($data, JSON_THROW_ON_ERROR), 'Secret Childname');
        });
        Notification::assertNotSentTo($a['teacher'], InAppNotification::class);
        Notification::assertNotSentTo($guardian, InAppNotification::class);
    }

    public function test_the_page_shows_only_my_notifications_in_my_language_and_the_header_counts_unread(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        app(Notifier::class)->send([$me], 'class.teacher_assigned', ['class' => 'c1', 'name' => 'Class One']);
        app(Notifier::class)->send([$other], 'class.teacher_assigned', ['class' => 'c2', 'name' => 'Class Two']);

        Livewire::actingAs($me)->test(NotificationsPage::class)
            ->assertSee('You were assigned to the class Class One.')->assertDontSee('Class Two')->assertSee('Mark all as read');

        $this->actingAs($me)->get('/app')->assertSee('1 unread notification');

        app()->setLocale('rw');
        Livewire::actingAs($me)->test(NotificationsPage::class)->assertSee('Washyizwe mu ishuri Class One.');
    }

    public function test_opening_marks_it_read_and_goes_to_the_right_page_and_other_peoples_ids_are_not_found(): void
    {
        $a = $this->makeSchool('A');
        app(Notifier::class)->send([$a['teacher']], 'class.teacher_assigned', ['class' => $a['assignedClass']->public_id, 'name' => 'X']);
        $notification = $a['teacher']->notifications()->firstOrFail();

        Livewire::actingAs($a['teacher'])->test(NotificationsPage::class)
            ->call('open', $notification->id)->assertRedirect(route('people.class', $a['assignedClass']->public_id));
        $this->assertNotNull($notification->fresh()->read_at);

        Livewire::actingAs($a['otherTeacher'])->test(NotificationsPage::class)->call('open', $notification->id)->assertNotFound();
    }

    public function test_mark_all_read_only_touches_my_own(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        app(Notifier::class)->send([$me, $other], 'content.approved', ['item' => 'i', 'code' => 'CI-1', 'version' => '1']);

        Livewire::actingAs($me)->test(NotificationsPage::class)->call('markAllRead');

        $this->assertSame(0, $me->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_old_notifications_are_pruned_on_a_schedule(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn ($e) => (string) ($e->description ?? ''))->implode(' ');
        $this->assertStringContainsString('prune-notifications', $commands);
        $this->assertTrue(class_exists(InAppNotification::class));
    }
}
