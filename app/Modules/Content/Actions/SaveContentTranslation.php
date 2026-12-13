<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Actions\Concerns\GuardsContent;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentTranslation;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Writes the words of a draft version in one language. The language must be an enabled CONTENT language,
 * which is a deliberate decision recorded in the language registry: nothing is assumed.
 */
final class SaveContentTranslation
{
    use GuardsContent;

    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, ContentItemVersion $version, string $locale, string $title, ?string $body, ?string $hint): ContentTranslation
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::DRAFT]);

        $data = Validator::make(
            ['locale' => $locale, 'title' => $title, 'body' => $body, 'hint' => $hint],
            [
                'locale' => ['required', Rule::exists('languages', 'code')->where('is_content_language', true)],
                'title' => ['required', 'string', 'min:1', 'max:200'],
                'body' => ['nullable', 'string', 'max:2000'],
                'hint' => ['nullable', 'string', 'max:200'],
            ],
        )->validate();

        $clean = fn (?string $v): ?string => $v === null || trim($v) === '' ? null : trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v));

        $translation = ContentTranslation::query()->updateOrCreate(
            ['content_item_version_id' => $version->id, 'locale' => $data['locale']],
            [
                'title' => $clean($data['title']), 'body' => $clean($data['body']), 'pronunciation_hint' => $clean($data['hint']),
                'reviewed' => false, 'reviewed_by_user_id' => null, 'reviewed_at' => null, 'last_edited_by_user_id' => $actor->id,
            ],
        );

        $this->audit->record('content_translation.saved', $translation, actorUserId: $actor->id, changes: ['version_id' => $version->id, 'locale' => $data['locale']]);

        return $translation;
    }

    public function remove(User $actor, ContentItemVersion $version, string $locale): void
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::DRAFT]);

        $translation = ContentTranslation::query()->where('content_item_version_id', $version->id)->where('locale', $locale)->first();
        $translation?->delete();

        $this->audit->record('content_translation.removed', null, actorUserId: $actor->id, changes: ['version_id' => $version->id, 'locale' => $locale]);
    }
}
