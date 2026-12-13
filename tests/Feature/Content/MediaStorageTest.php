<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Modules\Content\Models\MediaAsset;
use App\Modules\Content\Services\MediaStorage;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsContent;
use Tests\TestCase;

/** Every file is judged by its real bytes, and images are rebuilt rather than trusted. */
final class MediaStorageTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function store(string $bytes, ?string $name = 'file.bin'): MediaAsset
    {
        return app(MediaStorage::class)->store($this->author(), $bytes, $name);
    }

    private function rejects(string $bytes, string $expectedKey): void
    {
        try {
            $this->store($bytes);
            $this->fail('This file must be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(__($expectedKey), implode(' ', $e->errors()['file']));
        }
        $this->assertSame(0, MediaAsset::query()->count(), 'A rejected file must leave no record.');
        $this->assertSame([], Storage::disk('local')->allFiles(), 'A rejected file must not be stored.');
    }

    public function test_a_png_is_rebuilt_as_webp_and_stored_privately_under_a_random_name(): void
    {
        $asset = $this->store($this->pngBytes(30, 20), '../../Holiday photo.PNG');

        $this->assertSame('image', $asset->kind);
        $this->assertSame('image/webp', $asset->mime);
        $this->assertSame([30, 20], [$asset->width, $asset->height]);
        $this->assertSame('clean', $asset->scan_status);
        $this->assertMatchesRegularExpression('#^media/\d{4}/\d{2}/[0-9a-z]{26}\.webp$#', $asset->path);
        $this->assertStringNotContainsString('Holiday', $asset->path);
        $this->assertSame('Holiday photo.PNG', $asset->original_name, 'The name is only a label and is sanitised.');

        $stored = Storage::disk('local')->get($asset->path);
        $this->assertSame('RIFF', substr($stored, 0, 4));
        $this->assertSame('WEBP', substr($stored, 8, 4));
        $this->assertSame(hash('sha256', $stored), $asset->sha256);
        $this->assertContains('media.uploaded', AuditLog::query()->pluck('action')->all());
    }

    public function test_hidden_metadata_is_stripped_by_re_encoding(): void
    {
        $asset = $this->store($this->pngBytes(20, 20, 'SECRET-GPS-AND-DEVICE-DATA'));

        $this->assertStringNotContainsString('SECRET-GPS', Storage::disk('local')->get($asset->path));
    }

    public function test_code_appended_to_a_valid_image_does_not_survive(): void
    {
        $asset = $this->store($this->pngBytes().'<?php system($_GET["c"]); ?>');

        $this->assertStringNotContainsString('<?php', Storage::disk('local')->get($asset->path));
    }

    public function test_jpeg_and_webp_are_accepted_too(): void
    {
        $img = imagecreatetruecolor(10, 10);
        ob_start();
        imagejpeg($img);
        $jpeg = (string) ob_get_clean();
        ob_start();
        imagewebp($img);
        $webp = (string) ob_get_clean();

        $this->assertSame('image/webp', $this->store($jpeg)->mime);
        $this->assertSame('image/webp', $this->store($webp)->mime);
    }

    public function test_dangerous_and_unsupported_files_are_rejected_whatever_they_are_called(): void
    {
        foreach ([
            'php script' => '<?php echo shell_exec($_GET["c"]);',
            'svg with script' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'html page' => '<!doctype html><html><script>alert(1)</script></html>',
            'windows executable' => "MZ\x90\x00\x03\x00\x00\x00".str_repeat("\0", 64),
            'zip archive' => "PK\x03\x04".str_repeat("\0", 64),
            'pdf' => "%PDF-1.4\n%".str_repeat('x', 64),
            'plain text' => 'just some words',
        ] as $label => $bytes) {
            try {
                $this->store($bytes, 'innocent.png');
                $this->fail("[{$label}] must be rejected even though it is named .png");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, MediaAsset::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_empty_and_oversized_files_are_rejected(): void
    {
        $this->rejects('', 'content.media.size');
        $this->rejects($this->pngBytes().str_repeat("\0", MediaStorage::MAX_AUDIO_BYTES), 'content.media.size');

        // A valid image that is bigger than the 2 MB image limit.
        $noise = imagecreatetruecolor(1200, 1200);
        for ($y = 0; $y < 1200; $y += 2) {
            for ($x = 0; $x < 1200; $x += 2) {
                imagesetpixel($noise, $x, $y, random_int(0, 0xFFFFFF));
            }
        }
        ob_start();
        imagepng($noise, null, 0);
        $big = (string) ob_get_clean();
        $this->assertGreaterThan(MediaStorage::MAX_IMAGE_BYTES, strlen($big));
        $this->rejects($big, 'content.media.size');
    }

    public function test_images_with_excessive_dimensions_are_rejected_before_decoding(): void
    {
        $this->rejects($this->pngBytes(5000, 1), 'content.media.dimensions');

        $tooManyPixels = imagecreate(4096, 4000);
        imagecolorallocate($tooManyPixels, 0, 0, 0);
        ob_start();
        imagepng($tooManyPixels);
        $bomb = (string) ob_get_clean();
        $this->assertLessThan(MediaStorage::MAX_IMAGE_BYTES, strlen($bomb), 'A tiny file that describes a huge image.');
        $this->rejects($bomb, 'content.media.dimensions');
    }

    public function test_a_truncated_image_is_rejected_as_corrupt(): void
    {
        $this->rejects(substr($this->pngBytes(40, 40), 0, 60), 'content.media.corrupt');
    }

    public function test_wav_and_mp3_audio_are_accepted_and_kept_as_they_are(): void
    {
        $wav = $this->store($this->wavBytes());
        $mp3 = $this->store($this->mp3Bytes());

        $this->assertSame(['audio', 'audio/wav'], [$wav->kind, $wav->mime]);
        $this->assertSame(['audio', 'audio/mpeg'], [$mp3->kind, $mp3->mime]);
        $this->assertStringEndsWith('.wav', $wav->path);
        $this->assertStringEndsWith('.mp3', $mp3->path);
        $this->assertSame($this->wavBytes(), Storage::disk('local')->get($wav->path));
    }

    public function test_audio_must_really_be_audio(): void
    {
        $this->rejects('ID3 this is plain text pretending to be an mp3', 'content.media.type');
    }

    public function test_identical_files_are_stored_once(): void
    {
        $one = $this->store($this->pngBytes(10, 10));
        $two = $this->store($this->pngBytes(10, 10));

        $this->assertSame($one->id, $two->id);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_files_are_never_placed_on_a_public_disk(): void
    {
        $asset = $this->store($this->pngBytes());

        $this->assertSame('local', $asset->disk);
        $this->assertFalse(file_exists(public_path($asset->path)));
        $this->assertSame('local', config('filesystems.default'));
        $this->assertArrayNotHasKey('path', $asset->toArray(), 'The storage path must not be serialised to clients.');
    }
}
