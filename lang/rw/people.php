<?php

declare(strict_types=1);

// INTERFACE-language strings for guardians, children and consent (Kinyarwanda).
//
// DRAFT: this translation has NOT yet been reviewed by a native Kinyarwanda speaker.
// It must be reviewed (wording, tone, orthography) before public launch. Consent wording especially
// needs review by a native speaker AND by counsel.
// Keys must always match lang/en/people.php (enforced by tests).

return [
    'status' => [
        'invited' => 'Yatumiwe', 'activated' => 'Yinjiye', 'declined' => 'Yanze', 'expired' => 'Yararangiye', 'cancelled' => 'Yahagaritswe',
        'active' => 'Ikora', 'archived' => 'Yabitswe', 'left' => 'Yavuyemo', 'granted' => 'Byemejwe', 'withdrawn' => 'Byakuweho',
    ],

    'relationships' => ['mother' => 'Mama', 'father' => 'Papa', 'grandparent' => 'Sogokuru cyangwa nyogokuru', 'guardian' => 'Umurera wemewe n\'amategeko', 'other' => 'Undi muntu umurera'],

    'fields' => [
        'display_name' => 'Izina umwana azitwa muri AkabaGO',
        'display_name_hint' => 'Izina rimwe cyangwa akabyiniriro birahagije. Ntukoreshe amazina yose y\'ibyangombwa.',
        'birth_year' => 'Umwaka yavukiyemo (si ngombwa)',
        'birth_month' => 'Ukwezi (si ngombwa)',
        'birth' => 'Yavutse',
        'birth_hint' => 'Tubika umwaka n\'ukwezi gusa, ntituzigera tubika itariki yuzuye.',
        'relationship' => 'Isano mufitanye n\'umwana',
    ],

    'invitation' => [
        'title' => 'Injiza umwana wawe mu ikalasi',
        'intro' => ':school ryagutumiye kwandikisha umwana muri :class.',
        'no_child_info' => 'Ishuri ntiryaduhaye amakuru yose ku mwana wawe. Wowe wihitiramo ibyo wandika hepfo, kandi nta kintu kiremwa utabyemeye.',
        'sign_in_first' => 'Usanzwe ufite konti. Injira kugira ngo ukomeze.',
        'step_account' => '1. Fungura konti yawe',
        'your_name' => 'Amazina yawe',
        'continue' => 'Komeza',
        'step_child' => '2. Amakuru y\'umwana wawe',
        'child_hint' => 'Tanga gusa ibikenewe. Ushobora kubihindura cyangwa kubisiba igihe cyose.',
        'submit' => 'Emera kandi wandike umwana wanjye',
        'decline' => 'Oya, kuraho uyu mutumirano',
        'invalid_title' => 'Uyu mutumirano ntushobora gukoreshwa',
        'invalid' => 'Uyu murongo w\'umutumirano ntukora. Wenda warangiye, wamaze gukoreshwa cyangwa warahagaritswe. Saba ishuri kukwoherereza undi.',
        'declined_title' => 'Umutumirano wavanyweho',
        'declined_text' => 'Umutumirano wavanyweho kandi aderesi yawe ya imeri yasibwe. Nta kintu cyerekeye umwana cyaremwe.',
    ],

    'consent' => [
        'title' => 'Ibyo wemeye',
        'notice_title' => 'Amabwiriza y\'ubuzima bwite',
        'version' => 'Verisiyo :version',
        'draft_warning' => 'IGISHUSHANYO, gitegereje isuzuma ry\'amategeko',
        'learner_profile' => 'Ndi umubyeyi cyangwa umurera wemewe n\'amategeko w\'uyu mwana, kandi nemeye ko AkabaGO ibika amakuru nanditse haruguru mu myirondoro y\'umwana wanjye.',
        'school_enrolment' => 'Nemeye ko abarimu n\'abayobozi ba :school bakorana na :class bashobora kubona izina ry\'umwana wanjye muri iryo kalasi.',
        'required' => 'Ugomba kubyemeza kugira ngo ukomeze.',
        'withdraw_anytime' => 'Ushobora gukuraho ibyo wemeye, cyangwa gusiba imyirondoro y\'umwana wawe, igihe cyose.',
        'unavailable' => 'Kwandikisha abana ntibirashoboka kuko amabwiriza y\'ubuzima bwite ataremezwa. Ongera ugerageze nyuma.',
        'purposes' => ['learner_profile' => 'Kubika imyirondoro y\'umwana wanjye', 'school_enrolment' => 'Kugaragariza abarimu b\'ikalasi izina ry\'umwana wanjye'],
    ],

    'class' => [
        'learners' => 'Abanyeshuri',
        'learners_note' => 'Hagaragara gusa amazina yahisemo ababyeyi. Kureba biranditswa.',
        'no_learners' => 'Nta mwana uranditswa. Bagaragara hano nyuma y\'uko umubyeyi yemeye umutumirano.',
        'invite_title' => 'Tumira umubyeyi',
        'invite_note' => 'Andika gusa aderesi ya imeri y\'umubyeyi. Ntukandike amakuru yose y\'umwana. Umubyeyi ayongeraho ubwe nyuma yo kwemera.',
        'guardian_email' => 'Aderesi ya imeri y\'umubyeyi',
        'send_invitation' => 'Ohereza umutumirano',
        'invitations' => 'Imitumirano',
        'no_invitations' => 'Nta mutumirano uraboneka.',
        'invited' => 'Umutumirano woherejwe.',
        'cancel' => 'Hagarika umutumirano',
        'cancelled' => 'Umutumirano wahagaritswe kandi aderesi ya imeri yarasibwe.',
        'expires' => 'urarangira ku wa :date',
        'already_invited' => 'Iyi aderesi isanzwe ifite umutumirano ufunguye kuri iri kalasi.',
    ],

    'children' => [
        'title' => 'Abana banjye',
        'intro' => 'Abana urera. Wowe gusa n\'abo wemereye nibo bashobora kubabona.',
        'empty' => 'Nta mwana uragaragara hano. Emera umutumirano uturutse ku ishuri ry\'umwana wawe kugira ngo utangire.',
    ],

    'child' => [
        'export' => 'Kuramo amakuru yose abitswe ku mwana wanjye',
        'export_hint' => 'Dosiye ushobora kubika. Uzabanza gusabwa ijambobanga ryawe.',
        'correct' => 'Gukosora ibi bisobanuro',
        'correct_hint' => 'Kosora izina cyangwa ukwezi k\'amavuko. Ishuri rihita rubona izina rishya.',
        'save' => 'Bika impinduka',
        'cancel' => 'Reka',
        'corrected' => 'Ibisobanuro byavuguruwe.',
        'details' => 'Amakuru',
        'school' => 'Ishuri n\'ikalasi',
        'no_school' => 'Ntari mu ikalasi.',
        'consents' => 'Ibyo wemeye',
        'archived_note' => 'Kwemera kwakuweho. Ishuri ntiriracyabona iyi myirondoro.',
        'rights_title' => 'Amahitamo yawe',
        'withdraw_text' => 'Gukuraho ibyo wemeye bikura umwana wawe mu makalasi yose ako kanya. Ishuri ntirishobora kumubona. Ushobora kureba imyirondoro no kuyisiba.',
        'withdraw_button' => 'Kuraho ibyo nemeye',
        'withdraw_confirm' => 'Gukura umwana wanjye mu ikalasi no gukuraho ibyo nemeye?',
        'withdrawn' => 'Ibyo wemeye byakuweho kandi umwana wawe yavuye mu ikalasi.',
        'delete_title' => 'Siba iyi myirondoro burundu',
        'delete_text' => 'Ibi bisiba burundu imyirondoro y\'umwana wawe n\'imyanya yo mu makalasi. Ntibisubira inyuma. Hasigara inyandiko y\'uko wemeye ukanakuraho, idafite izina ry\'umwana wawe.',
        'delete_type' => 'Kugira ngo wemeze, andika izina: :name',
        'delete_button' => 'Siba imyirondoro burundu',
        'delete_mismatch' => 'Izina ntirihuye.',
        'deleted' => 'Imyirondoro yasibwe burundu.',
    ],

    'caregivers' => [
        'title' => 'Abandi bantu',
        'intro' => 'Ushobora kureka undi muntu wizewe agufasha ku mwana wawe. Ashobora kubona imyirondoro n\'imikino y\'umwana, no gukoresha uburyo bw\'umwana. Ntashobora kwemera ikintu, gusubizayo, gukosora, gusiba, gukuramo amakuru y\'umwana cyangwa gutumira abandi: ibyo bikomeza kuba ibyawe.',
        'role_guardian' => 'Umubyeyi', 'role_helper' => 'Ufasha',
        'remove' => 'Mukureho', 'remove_confirm' => 'Mukureho :name? Ahita atakaza uburenganzira.',
        'pending' => 'Ubutumire bukitegerejwe', 'expires' => 'burarangira :date', 'cancel' => 'Hagarika ubutumire',
        'email' => 'Aderesi ya imeri ye', 'relationship' => 'Isano afitanye n\'umwana', 'invite' => 'Ohereza ubutumire',
        'limits_note' => 'Ubutumire bumara iminsi :days. Imeri ntisohoza izina ry\'umwana wawe.',
        'limit' => 'Umwana ashobora kugira abantu bakuru batarenga :count (harimo ubutumire bukitegerejwe).',
        'invited' => 'Ubutumire bwoherejwe.', 'cancelled' => 'Ubutumire bwahagaritswe.', 'removed' => 'Uwo muntu yakuweho.', 'left' => 'Nta burenganzira ugifite kuri uyu mwana.',
        'own_email' => 'Iyo ni aderesi yawe.', 'too_many_today' => 'Ubutumire bwabaye bwinshi uyu munsi kuri uyu mwana. Ongera ugerageze ejo.',
        'already_has_access' => 'Uwo muntu asanzwe afite uburenganzira kuri uyu mwana.',
        'invalid_title' => 'Ubu butumire ntibushobora gukoreshwa',
        'invalid' => 'Iyi link y\'ubutumire si yo. Ishobora kuba yararangiye, yarakoreshejwe cyangwa yarahagaritswe. Saba indi nshya.',
        'wrong_account' => 'Ubu butumire bwoherejwe kuri indi aderesi ya imeri. Sohoka ukoreshe konti ifite aderesi bwoherejweho.',
        'helper_view' => '{1} Umuntu 1 ashobora kubona iyi myirondoro (wowe).|[2,*] Abantu :count bashobora kubona iyi myirondoro, harimo nawe.',
        'leave' => 'Reka gufasha kuri uyu mwana', 'leave_confirm' => 'Ntuzongera kubona uyu mwana. Komeza?',
        'accept_title' => 'Fasha kurera umwana', 'accept_intro' => ':name yagutumiye gufasha kurera umwana we kuri AkabaGO.',
        'you_can' => 'Uzashobora',
        'can_list' => ['Kubona imyirondoro n\'ishuri ry\'umwana', 'Kubona amateka y\'imikino ye', 'Gukoresha uburyo bw\'umwana hamwe na we'],
        'you_cannot' => 'Ntuzashobora',
        'cannot_list' => ['Kwemera ikintu mu mwanya w\'umwana', 'Gusubizayo ibyemejwe, gukosora cyangwa gusiba imyirondoro', 'Gukuramo amakuru y\'umwana cyangwa gutumira abandi'],
        'no_name_yet' => 'Izina ry\'umwana rigaragara nyuma yo kwemera. Ushobora guhagarika gufasha igihe cyose.',
        'acknowledge' => 'Nasomye itangazo ry\'ibanga kandi nsobanukiwe uko uburenganzira bwanjye ku makuru y\'uyu mwana bukora.',
        'acknowledge_required' => 'Emeza ko wasomye itangazo ry\'ibanga.',
        'unavailable_now' => 'Ubu butumire ntibushobora kwemerwa ubu. Baza uwagutumiye.',
        'paused' => '{1} Uburenganzira bwawe ku mwana umwe buhagaritswe mu gihe konti y\'umubyeyi mukuru isuzumwa. Nta kintu gisibwa, kandi buragaruka iyo bikemutse.|[2,*] Uburenganzira bwawe ku bana :count buhagaritswe mu gihe konti z\'ababyeyi bakuru zisuzumwa. Nta kintu gisibwa, kandi buragaruka iyo bikemutse.',
        'accept' => 'Emera ukomeze', 'decline' => 'Oya, siba ubu butumire',
        'declined_title' => 'Ubutumire bwakuweho', 'declined_text' => 'Nta kintu cyasangijwe. Ushobora gufunga uru rupapuro.',
        'mail' => [
            'subject' => ':name yagutumiye gufasha ku mwana kuri AkabaGO', 'greeting' => 'Muraho,',
            'intro' => ':name yagutumiye gufasha kurera umwana we kuri AkabaGO.',
            'limited' => 'Wabasha kubona imyirondoro n\'imikino y\'umwana. Ntiwabasha guhindura cyangwa gusiba ikintu.',
            'action' => 'Fungura ubutumire', 'expires' => 'Iyi link imara iminsi :days.',
            'ignore' => 'Niba utari ubyiteze, ushobora kwirengagiza iyi imeri. Nta kintu kizaba.',
        ],
    ],

    'invitation_mail' => [
        'subject' => ':school ryagutumiye kwandikisha umwana wawe',
        'greeting' => 'Muraho,',
        'intro' => ':school ryagutumiye kwandikisha umwana muri :class. Ishuri ntiryaduhaye amakuru yose ku mwana wawe.',
        'action' => 'Fungura umutumirano',
        'expires' => 'Uyu murongo ukora iminsi :days kandi ukoreshwa rimwe gusa.',
        'ignore' => 'Niba utari witeze iyi imeri, ushobora kuyirengagiza. Nta kintu kizaba.',
    ],
];
