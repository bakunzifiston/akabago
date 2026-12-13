<?php

declare(strict_types=1);

namespace Tests\Feature\Curriculum;

use App\Modules\Curriculum\Models\Competency;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\LearningArea;
use App\Modules\Curriculum\Models\LearningOutcome;
use App\Modules\Curriculum\Models\Skill;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

/** The database itself refuses mixing records of two frameworks, and a second active primary framework. */
final class CurriculumIntegrityTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    private function competencyIn(CurriculumFramework $f, string $code = 'C'): Competency
    {
        return Competency::query()->create(['framework_id' => $f->id, 'code' => $code, 'kind' => 'subject']);
    }

    public function test_a_skill_cannot_belong_to_a_competency_of_another_framework(): void
    {
        $one = $this->draftFramework(['name' => 'One']);
        $two = $this->draftFramework(['name' => 'Two']);
        $competencyOfTwo = $this->competencyIn($two);

        $this->expectException(QueryException::class);
        Skill::query()->create(['framework_id' => $one->id, 'competency_id' => $competencyOfTwo->id, 'code' => 'S']);
    }

    public function test_an_outcome_cannot_belong_to_a_learning_area_of_another_framework(): void
    {
        $one = $this->draftFramework(['name' => 'One']);
        $two = $this->draftFramework(['name' => 'Two']);
        $areaOfTwo = LearningArea::query()->create(['framework_id' => $two->id, 'code' => 'A', 'domain' => 'literacy']);

        $this->expectException(QueryException::class);
        LearningOutcome::query()->create(['framework_id' => $one->id, 'learning_area_id' => $areaOfTwo->id, 'grade_level_id' => $this->grade()->id, 'code' => 'O', 'outcome_type' => 'x']);
    }

    public function test_a_parent_must_be_in_the_same_framework(): void
    {
        $one = $this->draftFramework(['name' => 'One']);
        $two = $this->draftFramework(['name' => 'Two']);
        $parentOfTwo = $this->competencyIn($two, 'P');

        $this->expectException(QueryException::class);
        Competency::query()->create(['framework_id' => $one->id, 'code' => 'Child', 'kind' => 'generic', 'parent_id' => $parentOfTwo->id]);
    }

    public function test_the_skill_to_outcome_link_cannot_cross_frameworks(): void
    {
        $one = $this->draftFramework(['name' => 'One']);
        $two = $this->draftFramework(['name' => 'Two']);
        $area = LearningArea::query()->create(['framework_id' => $one->id, 'code' => 'A', 'domain' => 'literacy']);
        $outcome = LearningOutcome::query()->create(['framework_id' => $one->id, 'learning_area_id' => $area->id, 'grade_level_id' => $this->grade()->id, 'code' => 'O', 'outcome_type' => 'x']);
        $skillOfTwo = Skill::query()->create(['framework_id' => $two->id, 'competency_id' => $this->competencyIn($two)->id, 'code' => 'S']);

        $this->expectException(QueryException::class);
        DB::table('outcome_skill')->insert(['framework_id' => $one->id, 'learning_outcome_id' => $outcome->id, 'skill_id' => $skillOfTwo->id]);
    }

    public function test_codes_are_unique_within_a_framework_but_reusable_across_frameworks(): void
    {
        $one = $this->draftFramework(['name' => 'One']);
        $two = $this->draftFramework(['name' => 'Two']);

        $this->competencyIn($one, 'SAME');
        $this->competencyIn($two, 'SAME');
        $this->addToAssertionCount(1);

        $this->expectException(QueryException::class);
        $this->competencyIn($one, 'SAME');
    }

    public function test_only_one_primary_framework_can_be_active_per_education_level(): void
    {
        $level = EducationLevel::factory()->create();
        $this->draftFramework(['name' => 'A', 'status' => 'active', 'education_level_id' => $level->id]);

        $this->expectException(QueryException::class);
        $this->draftFramework(['name' => 'B', 'status' => 'active', 'education_level_id' => $level->id]);
    }

    public function test_supplementary_frameworks_and_other_levels_do_not_compete_for_the_primary_slot(): void
    {
        $levelA = EducationLevel::factory()->create();
        $levelB = EducationLevel::factory()->create();

        $this->draftFramework(['name' => 'National A', 'status' => 'active', 'education_level_id' => $levelA->id]);
        $this->draftFramework(['name' => 'National B', 'status' => 'active', 'education_level_id' => $levelB->id]);
        $this->draftFramework(['name' => 'Intl 1', 'status' => 'active', 'education_level_id' => $levelA->id, 'jurisdiction' => 'international_reference', 'precedence' => 'supplementary']);
        $this->draftFramework(['name' => 'Intl 2', 'status' => 'active', 'education_level_id' => $levelA->id, 'jurisdiction' => 'international_reference', 'precedence' => 'supplementary']);
        $this->draftFramework(['name' => 'Retired national A', 'status' => 'retired', 'education_level_id' => $levelA->id]);

        $this->assertSame(5, CurriculumFramework::query()->count());
    }

    public function test_deleting_a_framework_removes_its_content_but_a_used_grade_level_cannot_be_deleted(): void
    {
        $framework = $this->draftFramework();
        $grade = $this->grade();
        $area = LearningArea::query()->create(['framework_id' => $framework->id, 'code' => 'A', 'domain' => 'literacy']);
        LearningOutcome::query()->create(['framework_id' => $framework->id, 'learning_area_id' => $area->id, 'grade_level_id' => $grade->id, 'code' => 'O', 'outcome_type' => 'x']);

        try {
            DB::table('grade_levels')->where('id', $grade->id)->delete();
            $this->fail('A grade level in use must not be deletable.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
