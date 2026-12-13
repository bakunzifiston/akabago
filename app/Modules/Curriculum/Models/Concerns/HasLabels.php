<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models\Concerns;

use App\Modules\Curriculum\Models\Translation;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Translated names for curriculum records.
 *
 * Fallback order for display: the requested language, then English, then any language that exists, then the
 * record's internal code. The result says whether the text has been reviewed by a native speaker, so the
 * interface can mark unreviewed wording instead of presenting it as settled.
 */
trait HasLabels
{
    /** @return HasMany<Translation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'translatable_id')
            ->where('translatable_type', static::LABEL_TYPE)->where('field', 'name');
    }

    /**
     * Requires the `translations` relation to be eager-loaded (strict mode forbids lazy loading).
     *
     * @return array{text: string, reviewed: bool, locale: string|null}
     */
    public function label(string $locale): array
    {
        $all = $this->translations->keyBy('locale');

        foreach ([$locale, 'en'] as $candidate) {
            if (($row = $all->get($candidate)) !== null) {
                return ['text' => $row->value, 'reviewed' => $row->reviewed, 'locale' => $row->locale];
            }
        }

        $any = $all->first();

        return $any === null
            ? ['text' => (string) $this->getAttribute('code'), 'reviewed' => false, 'locale' => null]
            : ['text' => $any->value, 'reviewed' => $any->reviewed, 'locale' => $any->locale];
    }
}
