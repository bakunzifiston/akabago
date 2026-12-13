<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class RetireFramework
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, CurriculumFramework $framework): CurriculumFramework
    {
        Gate::forUser($actor)->authorize('retire', $framework);

        if ($framework->status !== CurriculumFramework::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['framework' => __('curriculum.errors.not_active')]);
        }

        $framework->forceFill(['status' => CurriculumFramework::STATUS_RETIRED])->save();
        $this->audit->record('curriculum_framework.retired', $framework, actorUserId: $actor->id);

        return $framework;
    }
}
