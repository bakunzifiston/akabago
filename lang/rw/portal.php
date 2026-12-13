<?php

declare(strict_types=1);

// INTERFACE-language strings for the signed-in portal (Kinyarwanda).
//
// DRAFT: this translation has NOT yet been reviewed by a native Kinyarwanda speaker.
// It must be reviewed (wording, tone, orthography) before public launch.
// Keys must always match lang/en/portal.php (enforced by tests).

return [
    'select' => 'Hitamo…',

    'nav' => [
        'label' => 'Menyu y\'ahabanza',
        'dashboard' => 'Ahabanza',
        'schools' => 'Amashuri',
        'years' => 'Imyaka y\'amashuri',
        'classes' => 'Amasomo (amakalasi)',
        'children' => 'Abana banjye',
        'curriculum' => 'Integanyanyigisho',
        'curriculum_manage' => 'Gucunga integanyanyigisho',
        'content' => 'Ibikubiye mu masomo',
        'languages' => 'Indimi',
        'learn' => 'Twige hamwe',
        'activities' => 'Ibikorwa',
        'my_classes' => 'Amakalasi yanjye',
        'logout' => 'Sohoka',
    ],

    'status' => ['active' => 'Ikora', 'suspended' => 'Yahagaritswe'],

    'dashboard' => [
        'title' => 'Ahabanza',
        'welcome' => 'Murakaza neza, :name',
        'school_title' => 'Ishuri',
        'working_in' => 'Ukorera mu ishuri:',
        'no_access' => 'Konti yawe ntirahuzwa n\'ishuri. Baza umuyobozi w\'ishuri ryawe cyangwa ikipe ya AkabaGO.',
        'choose' => 'Hitamo ishuri utangiriremo akazi.',
        'switch_label' => 'Ishuri',
        'switch_button' => 'Hindura ishuri',
        'audited_note' => 'Guhindura ishuri byandikwa mu nyandiko z\'igenzura.',
        'in_development' => 'AkabaGO irimo kubakwa mu byiciro. Imyirondoro y\'abana, ibizamini n\'ibikorwa ntibirabaho.',
    ],

    'schools' => [
        'title' => 'Amashuri',
        'intro' => 'Andika amashuri mashya urebe ayakora. Abakozi b\'ishuri bongerwaho ukwabo.',
        'list_title' => 'Amashuri yose',
        'empty' => 'Nta shuri riraboneka.',
        'create_title' => 'Ongeraho ishuri',
        'create_button' => 'Ongeraho ishuri',
        'created' => 'Ishuri ryongeweho.',
        'code_hint' => 'Si ngombwa. Koresha kode y\'ishuri yemewe niba uyifite gusa.',
        'fields' => ['name' => 'Izina ry\'ishuri', 'type' => 'Ubwoko', 'code' => 'Kode y\'ishuri', 'email' => 'Imeri yo kuvugana', 'phone' => 'Telefone yo kuvugana'],
        'types' => ['public' => 'Rya leta', 'government_aided' => 'Rifashwa na leta', 'private' => 'Ryigenga', 'community' => 'Ryo mu muryango', 'other' => 'Irindi'],
    ],

    'years' => [
        'title' => 'Imyaka y\'amashuri',
        'intro' => 'Tegura umwaka w\'amashuri n\'ibihembwe byawo. Umwaka umwe gusa ushobora kuba uw\'ubu.',
        'list_title' => 'Imyaka n\'ibihembwe',
        'empty' => 'Nta mwaka w\'amashuri uraboneka.',
        'current' => 'Uw\'ubu',
        'create_title' => 'Ongeraho umwaka w\'amashuri',
        'create_button' => 'Bika umwaka w\'amashuri',
        'created' => 'Umwaka w\'amashuri wabitswe.',
        'terms_title' => 'Ibihembwe',
        'add_term' => 'Ongeraho igihembwe',
        'remove_term' => 'Kuraho iki gihembwe',
        'fields' => ['name' => 'Izina ry\'umwaka', 'starts' => 'Utangira', 'ends' => 'Urangira', 'current' => 'Uyu ni umwaka w\'ubu', 'term_name' => 'Izina ry\'igihembwe'],
    ],

    'classes' => [
        'title' => 'Amakalasi',
        'list_title' => 'Amakalasi y\'iri shuri',
        'empty' => 'Nta kalasi riraboneka.',
        'create_title' => 'Ongeraho ikalasi',
        'create_button' => 'Ongeraho ikalasi',
        'created' => 'Ikalasi ryongeweho.',
        'no_years' => 'Banza wongereho umwaka w\'amashuri.',
        'no_grades' => 'Nta byiciro by\'amakalasi biratunganywa. Bituruka ku nyandiko z\'integanyanyigisho zemewe, kandi bitunganywa n\'ikipe ya AkabaGO.',
        'capacity_of' => 'kugeza ku bana :count',
        'teachers' => 'Abarimu',
        'none' => 'nta n\'umwe',
        'assign_label' => 'Umwarimu uzashyirwaho',
        'choose_teacher' => 'Hitamo umwarimu…',
        'assign_button' => 'Shyiraho',
        'teacher_assigned' => 'Umwarimu yashyizweho.',
        'fields' => ['year' => 'Umwaka w\'amashuri', 'grade' => 'Icyiciro cy\'ikalasi', 'name' => 'Izina ry\'ikalasi', 'stream' => 'Ishami (si ngombwa)', 'capacity' => 'Umubare w\'abana ntarengwa (si ngombwa)'],
    ],

    'my_classes' => [
        'title' => 'Amakalasi yanjye',
        'intro' => 'Amakalasi washyizwemo ubu.',
        'empty' => 'Ntabwo uragenerwa ikalasi. Baza umuyobozi w\'ishuri.',
    ],
];
