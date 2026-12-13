<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use Database\Seeders\LanguageReferenceSeeder;

/** FICTIONAL curriculum data for tests. Nothing here resembles, or claims to be, a real curriculum. */
trait BuildsCurriculum
{
    protected function seedLanguages(): void
    {
        $this->seed(LanguageReferenceSeeder::class);
    }

    protected function roleUser(PlatformRole $role): User
    {
        $user = User::factory()->create(['name' => 'Fake '.$role->value]);
        PlatformRoleAssignment::query()->create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    protected function reviewedSource(?User $creator = null, ?User $reviewer = null): SourceDocument
    {
        return SourceDocument::query()->create([
            'title' => 'Fictional Test Document '.uniqid(), 'issuer' => 'Test Issuer', 'edition' => '1',
            'created_by_user_id' => ($creator ?? User::factory()->create())->id,
            'reviewed_by_user_id' => ($reviewer ?? User::factory()->create())->id, 'reviewed_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $override */
    protected function draftFramework(array $override = []): CurriculumFramework
    {
        return CurriculumFramework::query()->create([...[
            'name' => 'Fictional Framework', 'issuer' => 'Test Issuer', 'version' => uniqid(),
            'jurisdiction' => 'national', 'precedence' => 'primary', 'status' => 'draft',
            'created_by_user_id' => User::factory()->create()->id,
        ], ...$override]);
    }

    /**
     * A valid CSV of FICTIONAL content.
     *
     * @param  list<string>  $extraLines
     */
    protected function csv(string $gradeCode, array $extraLines = []): string
    {
        $lines = [
            'type,code,name_en,name_rw,official_code,parent_code,domain,kind,area_code,competency_code,grade_level_code,outcome_type,skill_codes,source_reference,sequence',
            "learning_area,AREA1,Fictional area one,Agace ka mbere k'ikitegererezo,,,literacy,,,,,,,p. 1,1",
            'competency,COMP1,Fictional competency,,,,,subject,AREA1,,,,,p. 2,1',
            'skill,SK1,Fictional skill one,,,,,,,COMP1,,,,p. 3,1',
            'skill,SK2,Fictional skill two,,,,,,,COMP1,,,,p. 3,2',
            "outcome,OUT1,Fictional outcome,,SRC-OUT-1,,,,AREA1,,{$gradeCode},fictional type,SK1;SK2,p. 4,1",
            ...$extraLines,
        ];

        return implode("\n", $lines)."\n";
    }

    protected function grade(): GradeLevel
    {
        return GradeLevel::factory()->create();
    }
}
