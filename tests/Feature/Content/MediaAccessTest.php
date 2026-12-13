<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\MediaAsset;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsContent;
use Tests\TestCase;

/** Files are reachable only through the controller, and only by the people entitled to them. */
final class MediaAccessTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    /** @return array{0: MediaAsset, 1: ContentItemVersion, 2: User} an image attached to a DRAFT */
    private function draftWithImage(): array
    {
        [, $version, $author] = $this->draftItem();
        $asset = $this->storeImage($author);
        app(AttachMedia::class)->handle($author, $version, $asset, null, 'A red square');

        return [$asset, $version->fresh(), $author];
    }

    private function publish(ContentItemVersion $version, User $author): void
    {
        $flow = app(AdvanceContentVersion::class);
        $reviewer = $this->author();
        $flow->submit($author, $version);
        foreach ($version->fresh()->translations as $t) {
            $flow->reviewTranslation($reviewer, $t);
        }
        $flow->approve($reviewer, $version->fresh());
        $flow->publish($reviewer, $version->fresh());
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        [$asset] = $this->draftWithImage();

        $this->get(route('media.show', $asset->public_id))->assertRedirect('/login');
    }

    public function test_draft_media_is_visible_to_content_staff_and_platform_admins_only(): void
    {
        [$asset] = $this->draftWithImage();
        $url = route('media.show', $asset->public_id);

        foreach ([PlatformRole::ContentAdmin, PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin] as $role) {
            $this->actingAs($this->roleUser($role))->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();

        // A suspended account has its session ended on the next request.
        $this->actingAs(User::factory()->suspended()->create())->get($url)->assertRedirect('/login');
    }

    public function test_media_of_a_published_version_is_visible_to_any_signed_in_user(): void
    {
        [$asset, $version, $author] = $this->draftWithImage();
        $this->publish($version, $author);

        $this->actingAs(User::factory()->create())->get(route('media.show', $asset->public_id))->assertOk();
    }

    public function test_media_stops_being_public_when_its_version_is_retired(): void
    {
        [$asset, $version, $author] = $this->draftWithImage();
        $this->publish($version, $author);
        app(AdvanceContentVersion::class)->retire($this->author(), $version->fresh());

        $this->actingAs(User::factory()->create())->get(route('media.show', $asset->public_id))->assertNotFound();
        $this->actingAs($this->author())->get(route('media.show', $asset->public_id))->assertOk();
    }

    public function test_a_file_used_only_by_an_unpublished_version_of_a_published_item_stays_private(): void
    {
        [$item, $version, $author] = $this->publishedItem();
        $draft = app(AdvanceContentVersion::class)->newVersion($this->author(), $item);
        $secret = $this->storeImage($author);
        app(AttachMedia::class)->handle($this->author(), $draft, $secret, null, 'Upcoming picture');

        $this->actingAs(User::factory()->create())->get(route('media.show', $secret->public_id))->assertNotFound();
    }

    public function test_the_response_carries_safe_headers_and_the_real_content_type(): void
    {
        [$asset] = $this->draftWithImage();

        $response = $this->actingAs($this->author())->get(route('media.show', $asset->public_id))->assertOk();

        $this->assertSame('image/webp', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('RIFF', substr($response->streamedContent(), 0, 4));
    }

    public function test_unpublished_media_is_never_cacheable_but_published_media_is(): void
    {
        [$asset, $version, $author] = $this->draftWithImage();
        $url = route('media.show', $asset->public_id);

        $draft = $this->actingAs($author)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $draft->headers->get('Cache-Control'), 'Draft media must not be kept by a shared browser.');
        $this->assertStringContainsString('Cookie', (string) $draft->headers->get('Vary'));

        $this->publish($version, $author);

        $live = $this->actingAs(User::factory()->create())->get($url)->assertOk();
        $this->assertStringContainsString('max-age=3600', (string) $live->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-store', (string) $live->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $live->headers->get('Cache-Control'), 'Never a shared/proxy cache.');

        app(AdvanceContentVersion::class)->retire($this->author(), $version->fresh());
        $retired = $this->actingAs($author)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $retired->headers->get('Cache-Control'), 'Once retired it is staff-only again.');
    }

    public function test_unknown_rejected_or_malformed_ids_are_all_just_404(): void
    {
        [$asset] = $this->draftWithImage();
        $asset->forceFill(['scan_status' => MediaAsset::SCAN_REJECTED])->save();
        $user = $this->author();

        $this->actingAs($user)->get(route('media.show', $asset->public_id))->assertNotFound();
        $this->actingAs($user)->get('/media/'.str_repeat('0', 26))->assertNotFound();
        $this->actingAs($user)->get('/media/..%2F..%2F.env')->assertNotFound();
        $this->actingAs($user)->get('/media/not-an-id')->assertNotFound();
    }

    public function test_a_pending_file_is_never_served_even_to_staff(): void
    {
        [$asset] = $this->draftWithImage();
        $asset->forceFill(['scan_status' => MediaAsset::SCAN_PENDING])->save();

        $this->actingAs($this->author())->get(route('media.show', $asset->public_id))->assertNotFound();
    }

    public function test_there_is_no_way_to_reach_the_file_without_the_controller(): void
    {
        [$asset] = $this->draftWithImage();
        $path = Storage::disk('local')->path($asset->path);

        $this->assertStringNotContainsString(public_path(), $path);
        $this->assertFalse(file_exists(public_path($asset->path)));
        $this->assertFalse(file_exists(public_path('storage/'.$asset->path)));
    }

    public function test_audio_is_served_with_its_own_type(): void
    {
        [, $version, $author] = $this->draftItem();
        $audio = app(MediaStorage::class)->store($author, $this->wavBytes(), 'say.wav');
        app(AttachMedia::class)->handle($author, $version, $audio, 'en', null);

        $response = $this->actingAs($author)->get(route('media.show', $audio->public_id))->assertOk();
        $this->assertSame('audio/wav', $response->headers->get('Content-Type'));
    }
}
