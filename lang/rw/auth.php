<?php

declare(strict_types=1);

// INTERFACE-language strings for sign-in screens (Kinyarwanda).
//
// DRAFT: this translation has NOT yet been reviewed by a native Kinyarwanda speaker.
// It must be reviewed (wording, tone, orthography) before public launch.
// Keys must always match lang/en/auth.php (enforced by tests).

return [
    'failed' => 'Aya makuru ntabwo ahuye n\'ayo dufite, cyangwa konti ntabwo ikora.',
    'password' => 'Ijambobanga si ryo.',
    'throttle' => 'Wagerageje kwinjira inshuro nyinshi. Ongera ugerageze mu masegonda :seconds.',
    'two_factor' => [
        'title' => 'Andika kode y\'umutekano',
        'intro' => 'Fungura porogaramu yawe ya authenticator wandike kode y\'imibare 6.',
        'code' => 'Kode iri muri porogaramu',
        'use_recovery' => 'Wabuze telefoni? Koresha kode yo kugarura',
        'recovery_code' => 'Kode yo kugarura',
        'submit' => 'Komeza',
    ],
    'confirm' => ['title' => 'Emeza ijambobanga ryawe', 'submit' => 'Emeza'],
    'back_to_login' => 'Subira ku rupapuro rwo kwinjira',

    'fields' => [
        'email' => 'Aderesi ya imeri',
        'password' => 'Ijambobanga',
    ],

    'show_password' => 'Erekana ijambobanga',
    'hide_password' => 'Hisha ijambobanga',
    'working' => 'Tegereza…',

    'login' => [
        'welcome' => 'Murakaza neza yongeye',
        'subtitle' => 'Injira mu kazi kawe kuri AkabaGO.',
        'secure_note' => 'Kwinjira kwawe kurinzwe. Ntituzigera tugaragaza cyangwa twohereza ijambobanga ryawe.',
        'title' => 'Injira',
        'remember' => 'Nzirikana kuri iki gikoresho',
        'submit' => 'Injira',
        'forgot' => 'Wibagiwe ijambobanga?',
    ],

    'forgot' => [
        'title' => 'Hindura ijambobanga',
        'intro' => 'Andika aderesi ya imeri yawe, tukohereze umurongo wo guhitamo ijambobanga rishya.',
        'submit' => 'Ohereza umurongo',
        'sent' => 'Niba iyo aderesi ifitanye isano na konti, umurongo urimo koherezwa.',
    ],

    'reset_mail' => [
        'subject' => 'Subiramo ijambobanga ryawe rya AkabaGO',
        'greeting' => 'Muraho,',
        'intro' => 'Twakiriye ubusabe bwo gusubiramo ijambobanga rya konti yawe ya AkabaGO.',
        'action' => 'Hitamo ijambobanga rishya',
        'expires' => 'Iyi link imara iminota :count kandi ikoreshwa rimwe gusa.',
        'ignore' => 'Niba utarabisabye, ushobora kwirengagiza iyi imeri. Ijambobanga ryawe ntirihinduka.',
    ],

    'reset' => [
        'title' => 'Hitamo ijambobanga rishya',
        'new_password' => 'Ijambobanga rishya',
        'confirm' => 'Emeza ijambobanga rishya',
        'hint' => 'Nibura inyuguti 12.',
        'submit' => 'Bika ijambobanga',
    ],
];
