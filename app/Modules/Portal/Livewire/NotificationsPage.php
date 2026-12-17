<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Identity\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The signed-in person's own notifications. Only ever reads through `$user->notifications()`, so another
 * person's notification id is simply "not found". The words are built here from a kind code and parameters,
 * in the viewer's current language.
 */
#[Layout('components.layouts.portal')]
final class NotificationsPage extends Component
{
    use WithPagination;

    public function open(string $id): mixed
    {
        $notification = $this->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return ($url = $this->urlFor($notification)) === null ? null : $this->redirect($url);
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $notifications = $this->user()->notifications()->paginate(20);

        return view('portal.notifications', [
            'notifications' => $notifications,
            'lines' => $notifications->getCollection()->mapWithKeys(fn (DatabaseNotification $n): array => [$n->id => $this->lineFor($n)]),
            'unread' => $this->user()->unreadNotifications()->count(),
        ])->title(__('portal.notifications.title'));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_if($user === null, 401);

        return $user;
    }

    private function lineFor(DatabaseNotification $n): string
    {
        $kind = (string) ($n->data['kind'] ?? '');
        $key = 'portal.notifications.kinds.'.str_replace('.', '_', $kind);
        $params = array_map('strval', (array) ($n->data['params'] ?? []));

        return trans()->has($key) ? __($key, $params) : __('portal.notifications.unknown');
    }

    private function urlFor(DatabaseNotification $n): ?string
    {
        $params = (array) ($n->data['params'] ?? []);

        return match ((string) ($n->data['kind'] ?? '')) {
            'content.review_requested', 'content.approved', 'content.returned' => isset($params['item']) ? route('content.item', ['itemId' => (string) $params['item']]) : null,
            'class.teacher_assigned', 'school.guardian_enrolled' => isset($params['class']) && $params['class'] !== '' ? route('people.class', ['classId' => (string) $params['class']]) : null,
            'guardian.caregiver_accepted' => isset($params['learner']) ? route('people.child', ['learnerId' => (string) $params['learner']]) : null,
            default => null,
        };
    }
}
