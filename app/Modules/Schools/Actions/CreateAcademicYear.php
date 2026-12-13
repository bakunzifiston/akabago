<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\AcademicYear;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creates an academic year and its terms in one transaction, for the ACTIVE school only. */
final class CreateAcademicYear
{
    public function __construct(private readonly AuditLogger $audit, private readonly CurrentSchool $current) {}

    /**
     * @param  array<string, mixed>  $input  name, starts_on, ends_on, is_current, terms[] (name, starts_on, ends_on)
     */
    public function handle(User $actor, array $input): AcademicYear
    {
        Gate::forUser($actor)->authorize('create', AcademicYear::class);

        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['school' => 'No active school.']);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:50', Rule::unique('academic_years', 'name')->where('school_id', $schoolId)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['boolean'],
            'terms' => ['array', 'max:6'],
            'terms.*.name' => ['required', 'string', 'max:50'],
            'terms.*.starts_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'terms.*.ends_on' => ['required', 'date', 'after:terms.*.starts_on', 'before_or_equal:ends_on'],
        ])->validate();

        $terms = array_values($data['terms'] ?? []);
        $this->assertTermsDoNotOverlap($terms);

        return DB::transaction(function () use ($actor, $data, $terms, $schoolId): AcademicYear {
            if (! empty($data['is_current'])) {
                // The database also allows only one current year per school (generated unique column).
                AcademicYear::query()->where('is_current', true)->update(['is_current' => false]);
            }

            $year = AcademicYear::query()->create([
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_current' => (bool) ($data['is_current'] ?? false),
            ]);

            foreach ($terms as $index => $term) {
                $year->terms()->create([
                    'school_id' => $schoolId,
                    'name' => $term['name'],
                    'sequence' => $index + 1,
                    'starts_on' => $term['starts_on'],
                    'ends_on' => $term['ends_on'],
                ]);
            }

            $this->audit->record('academic_year.created', $year, actorUserId: $actor->id, schoolId: $schoolId, changes: ['name' => $year->name, 'terms' => count($terms)]);

            return $year;
        });
    }

    /** @param  list<array<string, mixed>>  $terms */
    private function assertTermsDoNotOverlap(array $terms): void
    {
        usort($terms, fn (array $a, array $b): int => strcmp((string) $a['starts_on'], (string) $b['starts_on']));

        for ($i = 1; $i < count($terms); $i++) {
            if (strcmp((string) $terms[$i]['starts_on'], (string) $terms[$i - 1]['ends_on']) <= 0) {
                throw ValidationException::withMessages(['terms' => 'Terms must not overlap.']);
            }
        }
    }
}
