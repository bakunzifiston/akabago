<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/**
 * The single list of FICTIONAL demo people, shared by the seeder, the generated `docs/demo-accounts.md` and the tests.
 *
 * Every address uses the reserved `demo.akabago.test` domain, so a demo account can never collide with a real one.
 * Passwords and PINs are DETERMINISTIC (derived from the address and a fixed label) and UNIQUE per account. They are
 * only ever created by the DemoSeeder, which refuses to run outside local and testing environments.
 */
final class DemoDirectory
{
    public const DOMAIN = 'demo.akabago.test';

    private const SALT = 'akabago-local-demo-v1';

    /**
     * key => [name, role label, schools it belongs to, extra notes]
     *
     * @return array<string, array{name: string, role: string, scope: string, note: string}>
     */
    public static function accounts(): array
    {
        return [
            // Platform
            'super' => ['name' => 'Demo Super Admin', 'role' => 'Super administrator', 'scope' => 'Platform', 'note' => 'Full control. Can act on platform administrators.'],
            'platform' => ['name' => 'Demo Platform Admin', 'role' => 'Platform administrator', 'scope' => 'Platform', 'note' => 'People, Schools, Reports, Audit log. Cannot edit content.'],
            'author' => ['name' => 'Demo Content Author', 'role' => 'Content administrator', 'scope' => 'Platform', 'note' => 'Wrote the demo words and activities. Has one item waiting for review.'],
            'reviewer' => ['name' => 'Demo Content Reviewer', 'role' => 'Content administrator', 'scope' => 'Platform', 'note' => 'Second person for the two-person review rule.'],
            // School A
            'a.admin' => ['name' => 'Aline Uwase (demo)', 'role' => 'School administrator', 'scope' => 'School A', 'note' => 'Staff, classes, reports, guardian invitations.'],
            'a.teacher1' => ['name' => 'Eric Habimana (demo)', 'role' => 'Teacher', 'scope' => 'School A', 'note' => 'Main teacher of the Sunflowers class.'],
            'a.teacher2' => ['name' => 'Claudine Mukamana (demo)', 'role' => 'Teacher', 'scope' => 'School A', 'note' => 'Main teacher of the Hummingbirds class.'],
            'a.guardian1' => ['name' => 'Jean Bosco Niyonzima (demo)', 'role' => 'Guardian (primary)', 'scope' => 'School A', 'note' => 'Two children. Has one accepted caregiver and one pending invitation.'],
            'a.guardian2' => ['name' => 'Immaculée Uwimana (demo)', 'role' => 'Guardian (primary)', 'scope' => 'School A', 'note' => 'One child.'],
            'a.caregiver1' => ['name' => 'Grace Mukeshimana (demo)', 'role' => 'Additional caregiver (limited access)', 'scope' => 'School A', 'note' => 'Helps look after Keza (a child of Jean Bosco Niyonzima). Limited access: cannot consent, export, correct or delete.'],
            'a.guardian.suspended' => ['name' => 'Patrick Nsengimana (demo)', 'role' => 'Guardian (primary, ACCOUNT SUSPENDED)', 'scope' => 'School A', 'note' => 'Suspended on purpose: cannot sign in, and his caregiver is paused.'],
            'a.caregiver.paused' => ['name' => 'Solange Ingabire (demo)', 'role' => 'Additional caregiver (access PAUSED)', 'scope' => 'School A', 'note' => 'Would help with Tito, but her access is paused because his primary guardian is suspended.'],
            // School B
            'b.admin' => ['name' => 'Samuel Rugamba (demo)', 'role' => 'School administrator', 'scope' => 'School B', 'note' => 'Cannot see anything of School A (tries to open it get "not found").'],
            'b.teacher1' => ['name' => 'Diane Uwera (demo)', 'role' => 'Teacher', 'scope' => 'School B', 'note' => 'Main teacher of the Lakeside class.'],
            'b.teacher2' => ['name' => 'Olivier Kayitare (demo)', 'role' => 'Teacher', 'scope' => 'School B', 'note' => 'Main teacher of the Hilltop class.'],
            'b.guardian1' => ['name' => 'Marie Claire Mutesi (demo)', 'role' => 'Guardian (primary)', 'scope' => 'School B', 'note' => 'Two children.'],
            'b.guardian2' => ['name' => 'Theogene Bizimana (demo)', 'role' => 'Guardian (primary)', 'scope' => 'School B', 'note' => 'One child.'],
            'b.caregiver1' => ['name' => 'Beatrice Nyirahabimana (demo)', 'role' => 'Additional caregiver (limited access)', 'scope' => 'School B', 'note' => 'Helps look after Teta (a child of Marie Claire Mutesi). Limited access.'],
            // Combined roles
            'multi' => ['name' => 'Josiane Kamanzi (demo)', 'role' => 'Teacher at School A AND guardian at School B', 'scope' => 'Schools A and B', 'note' => 'Shows how one person holds two roles: two panels on the home page.'],
        ];
    }

    public static function email(string $key): string
    {
        return str_replace('.', '-', $key).'@'.self::DOMAIN;
    }

    /** Unique, deterministic, strong (mixed case, digits, symbol, 14+ characters). */
    public static function password(string $key): string
    {
        $h = hash('sha256', self::SALT.'|password|'.$key);

        return 'Akaba!'.ucfirst(substr($h, 0, 6)).'-'.strtoupper(substr($h, 6, 4)).'x26';
    }

    /** A unique 4-digit learner-mode PIN for guardians and caregivers (adults who use learner mode). */
    public static function pin(string $key): string
    {
        $pins = self::pins();

        return $pins[$key] ?? throw new \InvalidArgumentException("{$key} has no learner-mode PIN.");
    }

    /** @return array<string, string> */
    public static function pins(): array
    {
        static $pins = null;

        if ($pins !== null) {
            return $pins;
        }

        $used = [];
        $pins = [];
        foreach (array_keys(self::accounts()) as $key) {
            if (! (str_contains($key, 'guardian') || str_contains($key, 'caregiver') || $key === 'multi')) {
                continue;
            }

            $n = 1000 + (hexdec(substr(hash('sha256', self::SALT.'|pin|'.$key), 0, 6)) % 9000);
            while (isset($used[$n])) {
                $n = 1000 + (($n - 1000 + 1) % 9000);
            }
            $used[$n] = true;
            $pins[$key] = (string) $n;
        }

        return $pins;
    }

    /** A deterministic 64-character secret for a demo invitation link. */
    public static function token(string $label): string
    {
        return hash('sha256', self::SALT.'|token|'.$label);
    }
}
