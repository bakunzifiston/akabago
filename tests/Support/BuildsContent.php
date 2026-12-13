<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Actions\CreateContentItem;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\MediaAsset;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;

/** FAKE content and files for tests. Nothing here resembles real curriculum or real children's material. */
trait BuildsContent
{
    use BuildsCurriculum;

    protected function enableContentLanguages(string ...$codes): void
    {
        $this->seedLanguages();
        Language::query()->whereIn('code', $codes ?: ['en', 'rw'])->update(['is_content_language' => true]);
    }

    protected function author(): User
    {
        return $this->roleUser(PlatformRole::ContentAdmin);
    }

    protected function pngBytes(int $w = 20, int $h = 20, ?string $metadata = null): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        if ($metadata !== null) {
            // Insert a tEXt chunk (the PNG way to carry hidden text) right after the header.
            $chunkData = 'Comment'."\0".$metadata;
            $chunk = pack('N', strlen($chunkData)).'tEXt'.$chunkData.pack('N', crc32('tEXt'.$chunkData));
            $bytes = substr($bytes, 0, 33).$chunk.substr($bytes, 33);
        }

        return $bytes;
    }

    protected function wavBytes(): string
    {
        $data = str_repeat("\0\0", 400);

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', strlen($data)).$data;
    }

    protected function mp3Bytes(): string
    {
        return 'ID3'."\x03\x00\x00\x00\x00\x00\x00".str_repeat("\xFF\xFB\x90\x00", 100);
    }

    /**
     * An item with one draft version that already has English wording.
     *
     * @return array{0: ContentItem, 1: ContentItemVersion, 2: User} item, its draft version, its author
     */
    protected function draftItem(?User $author = null, string $type = 'word'): array
    {
        $author ??= $this->author();
        $item = app(CreateContentItem::class)->handle($author, $type);
        $version = $item->versions()->firstOrFail();
        app(SaveContentTranslation::class)->handle($author, $version, 'en', 'Fictional word', 'Example text', null);

        return [$item, $version->fresh(), $author];
    }

    /**
     * Runs an item all the way to published, using two different people.
     *
     * @return array{0: ContentItem, 1: ContentItemVersion, 2: User, 3: User} item, published version, author, reviewer
     */
    protected function publishedItem(): array
    {
        [$item, $version, $author] = $this->draftItem();
        $reviewer = $this->author();
        $flow = app(AdvanceContentVersion::class);

        $flow->submit($author, $version);
        foreach ($version->fresh()->translations as $t) {
            $flow->reviewTranslation($reviewer, $t);
        }
        $flow->approve($reviewer, $version->fresh());
        $flow->publish($reviewer, $version->fresh());

        return [$item->fresh(), $version->fresh(), $author, $reviewer];
    }

    protected function storeImage(User $by): MediaAsset
    {
        return app(MediaStorage::class)->store($by, $this->pngBytes(), 'picture.png');
    }

    protected function attachImage(User $by, ContentItemVersion $version): void
    {
        app(AttachMedia::class)->handle($by, $version, $this->storeImage($by), null, 'A red square');
    }

    protected function itemWithVersionCount(ContentItem $item): int
    {
        return $item->versions()->count();
    }
}
