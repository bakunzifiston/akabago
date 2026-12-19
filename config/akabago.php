<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| AkabaGO application settings
|--------------------------------------------------------------------------
|
| Product-level configuration. Anything that a school or administrator should
| be able to change at runtime belongs in the database (later phases), not here.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Languages: four separate concepts
    |--------------------------------------------------------------------------
    |
    | 1. interface   Language of menus, buttons and notices shown to an ADULT user.
    | 2. content     Language of learning content presented to a learner.
    | 3. instruction Language in which a school class is TAUGHT (recorded by the school).
    | 4. audio       Language / pronunciation of recorded audio attached to content.
    |
    | They never share a setting. Changing the interface language must never change
    | any of the other three.
    |
    | Only the interface languages are configured here (English and Kinyarwanda, as
    | decided by the Product Owner). Content, instruction and audio languages will be
    | managed in the database (a `languages` registry) from Phase 2/3. NO defaults are
    | assumed for them, and no language policy is encoded: an empty list means
    | "nothing configured yet", not "use English".
    |
    */

    'languages' => [

        // Names written in the language itself, so a visitor can find theirs.
        'native_names' => [
            'en' => 'English',
            'rw' => 'Kinyarwanda',
        ],

        'interface' => [
            'supported' => ['en', 'rw'],
            'default' => env('APP_LOCALE', 'en'),
        ],

        'content' => ['supported' => [], 'default' => null],
        'instruction' => ['supported' => [], 'default' => null],
        'audio' => ['supported' => [], 'default' => null],
    ],

    /*
    |--------------------------------------------------------------------------
    | Presentation
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Learning content
    |--------------------------------------------------------------------------
    */
    'content' => [
        // The kinds of learning material an item can be. Descriptive labels only: nothing here is curriculum.
        'item_types' => ['letter', 'word', 'picture', 'number', 'sentence', 'story', 'card'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Provisional enrolment (guardian invitations)
    |--------------------------------------------------------------------------
    */
    'provisional_enrollment' => [
        // How long an invitation link works. Clamped to 1..30 days in code.
        'expiry_days' => (int) env('AKABAGO_INVITATION_DAYS', 14),
    ],

    // Timestamps are stored in UTC. This is only used when showing times to people.
    'display_timezone' => env('AKABAGO_DISPLAY_TIMEZONE', 'Africa/Kigali'),

    // Staff (platform roles, school administrators, teachers) must use an authenticator app before they can use the portal.
    // Only switch this off on a local machine (TWO_FACTOR_ENFORCE=false).
    // Uploaded media. Files are always structurally checked; ClamAV adds a real antivirus scan.
    //   MEDIA_SCANNER=clamav  CLAMAV_ADDRESS=unix:///var/run/clamav/clamd.ctl  (or tcp://127.0.0.1:3310)
    // In production antivirus is REQUIRED by default: with no scanner configured, uploads are refused, never accepted unscanned.
    'media' => [
        'scanner' => env('MEDIA_SCANNER', 'structural'),
        'clamav_address' => env('CLAMAV_ADDRESS', 'unix:///var/run/clamav/clamd.ctl'),
        'clamav_timeout' => (int) env('CLAMAV_TIMEOUT', 10),
        'require_antivirus' => (bool) env('MEDIA_REQUIRE_ANTIVIRUS', env('APP_ENV') === 'production'),
    ],

    'two_factor' => [
        'enforce' => (bool) env('TWO_FACTOR_ENFORCE', true),
        // The "Protect your account" reminder on the dashboard. On by default; switch it off only on a local machine (TWO_FACTOR_NUDGE=false).
        'nudge' => (bool) env('TWO_FACTOR_NUDGE', true),
    ],
];
