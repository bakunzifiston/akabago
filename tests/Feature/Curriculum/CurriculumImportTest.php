<?php

declare(strict_types=1);

namespace Tests\Feature\Curriculum;

use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Models\LearningOutcome;
use App\Modules\Curriculum\Models\Skill;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

final class CurriculumImportTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLanguages();
    }

    /** @return list<string> */
    private function errorsFor(string $csv): array
    {
        try {
            app(ImportFrameworkCsv::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $this->draftFramework(), $csv);
        } catch (ValidationException $e) {
            return array_values(array_merge(...array_values($e->errors())));
        }

        return [];
    }

    private function nothingImported(): bool
    {
        return DB::table('skills')->count() === 0 && DB::table('learning_areas')->count() === 0 && DB::table('competencies')->count() === 0
            && DB::table('learning_outcomes')->count() === 0 && DB::table('translations')->count() === 0;
    }

    public function test_a_valid_file_imports_everything_with_unreviewed_labels_and_no_invented_codes(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();
        $grade = $this->grade();

        $counts = app(ImportFrameworkCsv::class)->handle($admin, $framework, $this->csv($grade->code));

        $this->assertSame(['learning_area' => 1, 'competency' => 1, 'skill' => 2, 'outcome' => 1], $counts);

        $outcome = LearningOutcome::query()->with('skills')->firstOrFail();
        $this->assertSame('SRC-OUT-1', $outcome->official_code, 'An official code is kept only when the file supplies it.');
        $this->assertEqualsCanonicalizing(['SK1', 'SK2'], $outcome->skills->pluck('code')->all());
        $this->assertSame($grade->id, $outcome->grade_level_id);

        $skill = Skill::query()->where('code', 'SK1')->firstOrFail();
        $this->assertNull($skill->official_code, 'No official code may ever be invented.');
        $this->assertSame('p. 3', $skill->source_reference);

        $this->assertTrue(Translation::query()->where('reviewed', true)->doesntExist(), 'Imported wording starts as unreviewed.');
        $this->assertSame(2, Translation::query()->where('translatable_type', 'learning_area')->count(), 'English and Kinyarwanda.');
        $this->assertContains('curriculum_framework.imported', AuditLog::query()->pluck('action')->all());
    }

    public function test_hierarchy_columns_link_rows_to_each_other(): void
    {
        $grade = $this->grade();
        $csv = $this->csv($grade->code, [
            'learning_area,AREA2,Child area,,,AREA1,numeracy,,,,,,,,2',
            'competency,COMP2,Child competency,,,COMP1,,generic,,,,,,,2',
        ]);

        app(ImportFrameworkCsv::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $this->draftFramework(), $csv);

        $parent = DB::table('learning_areas')->where('code', 'AREA1')->value('id');
        $this->assertSame($parent, DB::table('learning_areas')->where('code', 'AREA2')->value('parent_id'));
        $this->assertSame(DB::table('competencies')->where('code', 'COMP1')->value('id'), DB::table('competencies')->where('code', 'COMP2')->value('parent_id'));
    }

    public function test_a_single_bad_line_imports_nothing_and_names_the_line(): void
    {
        $grade = $this->grade();
        $errors = $this->errorsFor($this->csv($grade->code, ['skill,SK3,Orphan skill,,,,,,,NOPE,,,,,3']));

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Line 7', $errors[0]);
        $this->assertStringContainsString('NOPE', $errors[0]);
        $this->assertTrue($this->nothingImported(), 'All-or-nothing: a rejected file must leave no trace.');
    }

    public function test_each_kind_of_mistake_is_reported_with_its_line(): void
    {
        $grade = $this->grade();
        $h = 'type,code,name_en,domain,kind,area_code,competency_code,grade_level_code,outcome_type,skill_codes';

        $cases = [
            'bad type' => ["{$h}\nplanet,X1,Name,,,,,,,", 'not a valid type'],
            'bad code' => ["{$h}\nlearning_area,bad code!,Name,literacy,,,,,,", 'must be 1 to 60'],
            'no name' => ["{$h}\nlearning_area,A1,,literacy,,,,,,", 'needs a name'],
            'bad domain' => ["{$h}\nlearning_area,A1,Name,music,,,,,,", 'domain must be'],
            'bad kind' => ["{$h}\ncompetency,C1,Name,,wizard,,,,,", 'kind must be'],
            'skill without competency' => ["{$h}\nskill,S1,Name,,,,,,,", 'needs a competency_code'],
            'outcome missing fields' => ["{$h}\noutcome,O1,Name,,,,,,,", 'needs area_code'],
            'unknown grade level' => ["{$h}\nlearning_area,A1,Area,other,,,,,,\noutcome,O1,Out,,,A1,,not-a-grade,type,", 'does not exist'],
            'unknown skill code' => ["{$h}\nlearning_area,A1,Area,other,,,,,,\noutcome,O1,Out,,,A1,,{$grade->code},type,GHOST", 'GHOST'],
            'duplicate code' => ["{$h}\nlearning_area,A1,One,other,,,,,,\nlearning_area,A1,Two,other,,,,,,", 'already used on line 2'],
            'wrong column count' => ["{$h}\nlearning_area,A1,Name", 'values but the header has'],
        ];

        foreach ($cases as $label => [$csv, $expected]) {
            $errors = implode(' | ', $this->errorsFor($csv));
            $this->assertStringContainsString($expected, $errors, "Case [{$label}] produced: {$errors}");
            $this->assertTrue($this->nothingImported(), "Case [{$label}] left data behind.");
            DB::table('curriculum_frameworks')->delete();
        }
    }

    public function test_header_problems_are_rejected(): void
    {
        $this->assertStringContainsString('Unknown column', implode(' ', $this->errorsFor("type,code,name_en,secret_field\nskill,S,N,x")));
        $this->assertStringContainsString('required column "type"', implode(' ', $this->errorsFor("code,name_en\nS,N")));
        $this->assertStringContainsString('at least one name column', implode(' ', $this->errorsFor("type,code\nskill,S")));
        $this->assertStringContainsString('name_fr', implode(' ', $this->errorsFor("type,code,name_fr\nskill,S,N")), 'French is not a registered language, so its name column is refused.');
    }

    public function test_bad_files_are_rejected(): void
    {
        $this->assertStringContainsString('not valid UTF-8', implode(' ', $this->errorsFor("type,code,name_en\nskill,S,\xC3\x28")));
        $this->assertStringContainsString('no rows', implode(' ', $this->errorsFor('type,code,name_en')));
        $this->assertStringContainsString('more than', implode(' ', $this->errorsFor("type,code,name_en\n".str_repeat("learning_area,A,N\n", 5001))));
        $this->assertStringContainsString('UTF-8', implode(' ', $this->errorsFor("type,code,name_en\nskill,S,N\0x")));

        $this->expectException(ValidationException::class);
        app(ImportFrameworkCsv::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $this->draftFramework(), str_repeat('a', ImportFrameworkCsv::MAX_BYTES + 1));
    }

    public function test_a_byte_order_mark_and_control_characters_are_tolerated_safely(): void
    {
        $grade = $this->grade();
        $csv = "\xEF\xBB\xBF".$this->csv($grade->code, ["skill,SK9,Name\x07with bell,,,,,,,COMP1,,,,,9"]);

        app(ImportFrameworkCsv::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $this->draftFramework(), $csv);

        $this->assertSame('Namewith bell', Translation::query()->where('translatable_type', 'skill')->whereIn('translatable_id', Skill::query()->where('code', 'SK9')->select('id'))->value('value'));
    }

    public function test_import_only_goes_into_an_empty_draft(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();
        $grade = $this->grade();

        app(ImportFrameworkCsv::class)->handle($admin, $framework, $this->csv($grade->code));

        try {
            app(ImportFrameworkCsv::class)->handle($admin, $framework, $this->csv($grade->code));
            $this->fail('Second import must be refused.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already has content', implode(' ', $e->errors()['file']));
        }

        $framework->forceFill(['status' => 'active'])->save();
        $this->expectException(ValidationException::class);
        app(ImportFrameworkCsv::class)->handle($admin, $framework, $this->csv($grade->code));
    }

    public function test_only_people_who_manage_curriculum_can_import(): void
    {
        $grade = $this->grade();

        foreach ([User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            try {
                app(ImportFrameworkCsv::class)->handle($user, $this->draftFramework(), $this->csv($grade->code));
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertTrue($this->nothingImported());
    }

    public function test_the_import_does_not_pick_up_a_language_the_registry_does_not_know(): void
    {
        $this->assertNotEmpty($this->errorsFor("type,code,name_sw\nskill,S,Jina"));
    }
}
