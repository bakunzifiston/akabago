<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Activities\Models\Activity;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Services\MembershipResolver;

/**
 * What the portal menu shows for one person. Links are a convenience only: every page and action is still
 * authorised on the server. The same rules as before, now grouped for the sidebar and given an icon.
 */
final class PortalNavigation
{
    public function __construct(private readonly MembershipResolver $resolver) {}

    /**
     * @return array{groups: list<array{key: string, label: string, items: list<array{route: string, label: string, icon: string, match: list<string>, tone: string}>}>, role: array{key: string, label: string, tone: string}}
     */
    public function for(User $user, ?int $schoolId): array
    {
        $groups = [
            'home' => [['portal.dashboard', 'portal.nav.dashboard', 'layout-dashboard', ['portal.dashboard'], 'brand']],
            'family' => [], 'teaching' => [], 'school' => [], 'content' => [], 'platform' => [],
            'account' => [
                ['notifications', 'portal.nav.notifications', 'bell', ['notifications'], 'coral'],
                ['account', 'portal.nav.account', 'user-round', ['account'], 'bloom'],
                ['security', 'portal.nav.security', 'shield-check', ['security'], 'grow'],
            ],
        ];

        $guardian = Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->exists();
        $effective = Guardianship::query()->where('user_id', $user->id)->effective()->exists();
        $primary = Guardianship::query()->where('user_id', $user->id)->where('is_primary', true)->where('status', Guardianship::STATUS_ACTIVE)->exists();

        if ($guardian) {
            // Includes a caregiver whose access is paused, so they can see why the child is not listed.
            $groups['family'][] = ['people.children', 'portal.nav.children', 'baby', ['people.children', 'people.child'], 'coral'];
        }
        if ($effective) {
            $groups['family'][] = ['guardian.learn', 'portal.nav.learn', 'gamepad-2', ['guardian.learn'], 'sun'];
        }

        $groups['content'][] = ['curriculum.browser', 'portal.nav.curriculum', 'book-open', ['curriculum.browser'], 'magic'];
        if ($user->can('create', CurriculumFramework::class)) {
            $groups['content'][] = ['curriculum.manage', 'portal.nav.curriculum_manage', 'library', ['curriculum.manage', 'curriculum.levels', 'curriculum.wording'], 'magic'];
        }
        if ($user->can('viewAny', ContentItem::class)) {
            $groups['content'][] = ['content.library', 'portal.nav.content', 'layers', ['content.library', 'content.item'], 'bloom'];
        }
        if ($user->can('viewAny', Activity::class)) {
            $groups['content'][] = ['activities.library', 'portal.nav.activities', 'puzzle', ['activities.library', 'activities.editor'], 'coral'];
        }
        if ($user->can('manage-languages')) {
            $groups['content'][] = ['content.languages', 'portal.nav.languages', 'languages', ['content.languages'], 'learn'];
        }

        if ($user->isPlatformStaff()) {
            $groups['platform'] = [
                ['schools.index', 'portal.nav.schools', 'building-2', ['schools.index'], 'brand'],
                ['admin.users', 'portal.nav.users', 'user-cog', ['admin.users'], 'magic'],
                ['reports', 'portal.nav.reports', 'chart-column', ['reports'], 'grow'],
                ['admin.audit', 'portal.nav.audit', 'scroll-text', ['admin.audit'], 'sun'],
            ];
        }

        $isAdmin = false;
        $isTeacher = false;
        if ($schoolId !== null) {
            if ($this->resolver->canManage($user, $schoolId)) {
                $isAdmin = true;
                $groups['school'] = [
                    ['schools.years', 'portal.nav.years', 'calendar-range', ['schools.years'], 'learn'],
                    ['schools.classes', 'portal.nav.classes', 'school', ['schools.classes', 'people.class'], 'brand'],
                    ['schools.staff', 'portal.nav.staff', 'users', ['schools.staff'], 'magic'],
                ];
                if (! $user->isPlatformStaff()) {
                    $groups['school'][] = ['reports', 'portal.nav.reports', 'chart-column', ['reports'], 'grow'];
                }
            }

            if ($this->resolver->activeMembership($user, $schoolId, MembershipType::Teacher) !== null) {
                $isTeacher = true;
                $groups['teaching'][] = ['schools.my-classes', 'portal.nav.my_classes', 'graduation-cap', ['schools.my-classes'], 'sun'];
            }
        }

        $out = [];
        foreach ($groups as $key => $items) {
            if ($items === []) {
                continue;
            }
            $out[] = [
                'key' => $key, 'label' => __('portal.nav_groups.'.$key),
                'items' => array_map(fn (array $i): array => ['route' => $i[0], 'label' => __($i[1]), 'icon' => $i[2], 'match' => $i[3], 'tone' => $i[4]], $items),
            ];
        }

        return ['groups' => $out, 'role' => $this->role($user, $isAdmin, $isTeacher, $guardian, $primary)];
    }

    /** @return array{key: string, label: string, tone: string} the person's main role, for the badge next to their name */
    private function role(User $user, bool $isAdmin, bool $isTeacher, bool $guardian, bool $primary): array
    {
        $key = match (true) {
            $user->isPlatformStaff() => 'platform',
            $user->hasPlatformRole(PlatformRole::ContentAdmin) => 'content',
            $isAdmin => 'school',
            $isTeacher => 'teacher',
            $guardian && $primary => 'guardian',
            $guardian => 'caregiver',
            default => 'member',
        };

        return ['key' => $key, 'label' => __('portal.roles.'.$key), 'tone' => ['platform' => 'brand', 'content' => 'magic', 'school' => 'learn', 'teacher' => 'sun', 'guardian' => 'coral', 'caregiver' => 'grow', 'member' => 'brand'][$key]];
    }
}
