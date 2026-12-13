<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Modules\Curriculum\Models\Skill;
use App\Modules\Curriculum\Models\Translation;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

final class LabelFallbackTest extends TestCase
{
    /** @param  array<string, array{0: string, 1: bool}>  $labels */
    private function skillWith(array $labels): Skill
    {
        $skill = new Skill(['code' => 'CODE-1']);
        $skill->setRelation('translations', new Collection(array_map(
            fn (string $locale, array $row): Translation => new Translation(['locale' => $locale, 'value' => $row[0], 'reviewed' => $row[1]]),
            array_keys($labels),
            array_values($labels),
        )));

        return $skill;
    }

    public function test_the_requested_language_wins(): void
    {
        $label = $this->skillWith(['en' => ['English', true], 'rw' => ['Kinyarwanda text', false]])->label('rw');

        $this->assertSame(['text' => 'Kinyarwanda text', 'reviewed' => false, 'locale' => 'rw'], $label);
    }

    public function test_english_is_the_fallback_then_any_language_then_the_code(): void
    {
        $this->assertSame('English', $this->skillWith(['en' => ['English', true]])->label('rw')['text']);
        $this->assertSame('Only French', $this->skillWith(['fr' => ['Only French', false]])->label('rw')['text']);

        $bare = $this->skillWith([])->label('rw');
        $this->assertSame('CODE-1', $bare['text'], 'With no wording at all the internal code is shown, never an empty string.');
        $this->assertNull($bare['locale']);
        $this->assertFalse($bare['reviewed']);
    }
}
