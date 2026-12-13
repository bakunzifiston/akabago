<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The language registry. Enabling a language as a CONTENT, INSTRUCTION or AUDIO language is a deliberate
 * decision with product and policy consequences, so every change is audited. The INTERFACE flag is read-only
 * here: interface languages are controlled by the application configuration and translations.
 */
final class UpdateLanguage
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array{content?: bool, instruction?: bool, audio?: bool}  $flags */
    public function setFlags(User $actor, Language $language, array $flags): Language
    {
        Gate::forUser($actor)->authorize('manage-languages');

        $before = $language->only(['is_content_language', 'is_instruction_language', 'is_audio_language']);

        $language->forceFill([
            'is_content_language' => (bool) ($flags['content'] ?? $language->is_content_language),
            'is_instruction_language' => (bool) ($flags['instruction'] ?? $language->is_instruction_language),
            'is_audio_language' => (bool) ($flags['audio'] ?? $language->is_audio_language),
        ])->save();

        $this->audit->record('language.flags_changed', null, actorUserId: $actor->id, changes: ['code' => $language->code, 'before' => $before, 'after' => $language->only(array_keys($before))]);

        return $language;
    }

    public function add(User $actor, string $code, string $nativeName): Language
    {
        Gate::forUser($actor)->authorize('manage-languages');

        $data = Validator::make(['code' => strtolower(trim($code)), 'name' => trim($nativeName)], [
            'code' => ['required', 'regex:/^[a-z]{2,3}$/', Rule::unique('languages', 'code')],
            'name' => ['required', 'string', 'max:100'],
        ])->validate();

        $language = Language::query()->create(['code' => $data['code'], 'name_native' => $data['name']]);
        $this->audit->record('language.added', null, actorUserId: $actor->id, changes: ['code' => $language->code]);

        return $language->fresh() ?? $language;
    }
}
