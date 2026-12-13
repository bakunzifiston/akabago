<?php

declare(strict_types=1);

// INTERFACE-language strings for activities, the learner player and learner mode (Kinyarwanda).
//
// DRAFT: this translation has NOT yet been reviewed by a native Kinyarwanda speaker.
// It must be reviewed (wording, tone, orthography) before public launch. The strings a CHILD sees
// (activities.player.*, activities.learner.*) especially need review by a native speaker with early-grade experience.
// Keys must always match lang/en/activities.php (enforced by tests).

return [
    'types' => ['picture_to_word' => 'Reba ishusho, uhitemo ijambo', 'listen_and_choose' => 'Umva ijambo, uhitemo ishusho'],
    'status' => ['draft' => 'Igishushanyo', 'published' => 'Cyatangajwe', 'retired' => 'Cyahagaritswe'],

    'errors' => [
        'bad_items' => 'Kimwe cyangwa byinshi muri ibyo ntibishobora gukoreshwa. Ibifite verisiyo yatangajwe gusa nibyo bishobora guhitamo.',
        'open_version' => 'Iki gikorwa gisanzwe gifite verisiyo y\'igishushanyo.',
        'not_draft' => 'Ibyo bishoboka gusa mu gihe verisiyo ari igishushanyo.',
        'not_published' => 'Verisiyo yatangajwe gusa niyo ishobora guhagarikwa.',
        'publisher_involved' => 'Uwakoze iki gikorwa cyangwa uwagihinduye bwa nyuma ntashobora kugitangaza. Saba mugenzi wawe.',
        'not_playable' => 'Iki gikorwa ntikirashobora gukinwa. Gikeneye umutwe mu rurimi rwemewe, n\'ibintu bihagije bifite amashusho, amagambo cyangwa amajwi byo muri urwo rurimi.',
        'no_such_child' => 'Ushobora guhitamo gusa umwana urera.',
        'bad_language' => 'Hitamo kimwe mu ndimi zemewe.',
        'not_in_learner_mode' => 'Uburyo bw\'umwana bwarangiye. Saba umuntu mukuru kongera kubutangira.',
        'rejected' => 'Ibi ntibishoboye kubikwa.',
        'out_of_date' => 'Iki gikorwa cyavuguruwe. Ongera ugifungure.',
    ],

    'pin' => [
        'set_title' => 'Hitamo PIN y\'umuntu mukuru',
        'set_text' => 'Mbere yo guha umwana igikoresho ukeneye PIN. Niyo nzira yonyine yo gusohoka mu buryo bw\'umwana, bityo ikomeze ibe ibanga ryawe.',
        'password' => 'Ijambobanga rya konti yawe',
        'new' => 'PIN nshya',
        'confirm' => 'Subiramo PIN',
        'format' => 'Imibare 4 kugeza kuri 6.',
        'save' => 'Bika PIN',
        'saved' => 'PIN yabitswe.',
        'label' => 'PIN y\'umuntu mukuru',
        'format_error' => 'PIN igomba kuba imibare 4 kugeza kuri 6.',
        'required_first' => 'Banza ushyireho PIN.',
        'wrong' => 'Iyo PIN si yo.',
        'too_many' => 'Wagerageje inshuro nyinshi. Tegereza amasegonda :seconds.',
        'left' => 'Uburyo bw\'umwana bwarangiye.',
    ],

    'learn' => [
        'title' => 'Twige hamwe',
        'intro' => 'Hitamo umwana n\'ururimi rw\'ibikorwa bye, hanyuma uhe umwana igikoresho. Umwana ashobora gukoresha ibikorwa gusa. Ukeneye PIN yawe kugira ngo usubire inyuma.',
        'no_children' => 'Nta mwana uraandikwa.',
        'no_languages' => 'Nta rurimi rw\'ibikubiye mu masomo ruremerwa, bityo nta cyo gukina. Umuyobozi ashobora kurushyiraho ku rupapuro rw\'indimi.',
        'child' => 'Umwana',
        'language' => 'Ururimi rw\'ibikorwa',
        'language_hint' => 'Ni iby\'iyi nama gusa. Nta cyo bihindura ku myirondoro y\'umwana wawe.',
        'start' => 'Tangira uburyo bw\'umwana',
        'how_to_leave' => 'Kugira ngo usohoke, kanda "Abantu bakuru" winjize PIN yawe.',
    ],

    'learner' => [
        'grownups' => 'Abantu bakuru',
        'home_title' => 'Dukine',
        'hello' => 'Muraho, :name!',
        'pick' => 'Hitamo icyo ukina.',
        'none' => 'Nta cyo gukina kiraboneka muri uru rurimi.',
    ],

    'player' => [
        'listen' => 'Umva',
        'try_again' => 'Gerageza irindi',
        'great' => 'Neza!',
        'all_done' => 'Warangije!',
        'done_text' => 'Warakoze kwitoza uyu munsi.',
        'back' => 'Subira inyuma',
        'question' => 'Ikibazo',
        'of' => 'kuri',
        'audio_missing' => 'Ijwi ntirishoboye gucurangwa.',
        'needs_js' => 'Iki gikorwa gikeneye ko JavaScript ifungurwa.',
    ],

    'exit' => [
        'title' => 'Abantu bakuru',
        'intro' => 'Injiza PIN yawe kugira ngo usohoke mu buryo bw\'umwana.',
        'button' => 'Sohoka mu buryo bw\'umwana',
        'back' => 'Subira ku bikorwa',
    ],

    'library' => [
        'title' => 'Ibikorwa',
        'intro' => 'Ibikorwa bihindura ibikubiye mu masomo byatangajwe ibintu umwana ashobora gukina. Buri gikorwa gisuzumwa n\'undi muntu mbere y\'uko abana bagikoresha.',
        'new' => 'Igikorwa gishya cy\'ubwoko',
        'create' => 'Kora igikorwa',
        'none' => 'Nta gikorwa kiraboneka.',
    ],

    'editor' => [
        'publish' => 'Tangaza', 'publish_confirm' => 'Gutangaza iyi verisiyo? Abana bazashobora kuyikina, kandi ntishobora guhindurwa nyuma.',
        'retire' => 'Hagarika', 'retire_confirm' => 'Guhagarika iyi verisiyo? Abana ntibazongera kuyibona.',
        'new_version' => 'Kora verisiyo nshya',
        'rules' => 'Undi muntu agomba kugitangaza: uwagikoze cyangwa uwagihinduye bwa nyuma ntashobora. Verisiyo zatangajwe zirahagarara. Kugira ngo uhindure imwe, kora verisiyo nshya.',
        'playable_none' => 'Ntikirashobora gukinwa mu rurimi urwo arirwo rwose.',
        'playable_in' => 'Gishobora gukinwa muri: :languages.',
        'items' => 'Ibikubiye mu masomo', 'options' => 'Ibisubizo byerekanwa kuri buri kibazo', 'options_hint' => 'Hagati ya 2 na 4. Ukeneye nibura ibintu bingana bityo bishobora gukoreshwa.',
        'choose_items' => 'Hitamo ibintu (ibyatangajwe gusa nibigaragara)', 'no_items' => 'Nta bikubiye mu masomo byatangajwe biraboneka.', 'save' => 'Bika amahitamo',
        'items_count' => 'Ibintu :count, ibisubizo :options kuri buri kibazo.',
        'titles' => 'Umutwe n\'amabwiriza', 'instructions' => 'Amabwiriza (si ngombwa)', 'save_title' => 'Bika umutwe',
        'flash' => [
            'structure_saved' => 'Byabitswe.', 'translation_saved' => 'Umutwe wabitswe.', 'published' => 'Cyatangajwe. Abana bashobora kugikina.',
            'retired' => 'Cyahagaritswe.', 'new_version' => 'Verisiyo nshya y\'igishushanyo yakozwe.',
        ],
    ],

    'practice' => [
        'title' => 'Imyitozo',
        'none' => 'Nta myitozo irabaho.',
        'summary' => 'Yakinnye inshuro :count. Ubwa nyuma ku wa :date.',
        'questions' => 'ibibazo :count',
        'stopped' => 'yahagaze hakiri kare',
    ],
];
