<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\School;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * Platform staff: browse the append-only audit trail. Read-only by construction (there is no write path here
 * and the model refuses updates and deletes). The log holds ids and codes, never passwords, tokens or free text
 * about a child, and everything is printed escaped. Opening this page is itself recorded.
 */
#[Layout('components.layouts.portal')]
final class AuditLogPage extends Component
{
    use WithPagination;

    private const PER_PAGE = 50;

    #[Url(as: 'action', history: false)]
    public string $action = '';

    #[Url(as: 'school', history: false)]
    public string $school = '';

    #[Url(as: 'actor', history: false)]
    public string $actor = '';

    #[Url(as: 'learner', history: false)]
    public string $learner = '';

    #[Url(as: 'from', history: false)]
    public string $from = '';

    #[Url(as: 'to', history: false)]
    public string $to = '';

    public function mount(AuditLogger $audit): void
    {
        $this->guard();
        $audit->record('audit.viewed', actorUserId: auth()->id(), actorRole: 'platform');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['action', 'school', 'actor', 'learner', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('action', 'school', 'actor', 'learner', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $this->guard();

        $query = AuditLog::query()->orderByDesc('id');

        if ($this->action !== '') {
            $query->where('action', $this->action);
        }

        if (ctype_digit($this->school)) {
            $query->where('school_id', (int) $this->school);
        }

        if (ctype_digit($this->actor)) {
            $query->where('actor_user_id', (int) $this->actor);
        } elseif (trim($this->actor) !== '') {
            $like = '%'.addcslashes(trim($this->actor), '%_\\').'%';
            $query->whereIn('actor_user_id', User::query()->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))->select('id'));
        }

        if (ctype_digit($this->learner)) {
            $query->where('learner_id', (int) $this->learner);
        }

        if (($start = $this->day($this->from, false)) !== null) {
            $query->where('occurred_at', '>=', $start);
        }

        if (($end = $this->day($this->to, true)) !== null) {
            $query->where('occurred_at', '<=', $end);
        }

        $rows = $query->paginate(self::PER_PAGE);

        return view('portal.audit', [
            'rows' => $rows,
            'actors' => User::withTrashed()->whereIn('id', $rows->pluck('actor_user_id')->filter()->unique())->pluck('name', 'id'),
            'schools' => School::query()->orderBy('name')->pluck('name', 'id'),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'timezone' => (string) config('akabago.display_timezone'),
        ])->title(__('portal.audit.title'));
    }

    /** A calendar day in the display timezone, as a UTC instant (start or end of that day). */
    private function day(string $value, bool $endOfDay): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, (string) config('akabago.display_timezone'));
        } catch (Throwable) {
            return null;
        }

        return $day === null ? null : ($endOfDay ? $day->endOfDay() : $day->startOfDay())->utc();
    }

    private function guard(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin), 403);
    }
}
