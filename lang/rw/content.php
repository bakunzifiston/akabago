<?php

declare(strict_types=1);

// INTERFACE-language strings for learning content screens (Kinyarwanda).
//
// DRAFT: this translation has NOT yet been reviewed by a native Kinyarwanda speaker.
// It must be reviewed (wording, tone, orthography) before public launch.
// Keys must always match lang/en/content.php (enforced by tests).

return [
    'types' => ['letter' => 'Inyuguti', 'word' => 'Ijambo', 'picture' => 'Ishusho', 'number' => 'Umubare', 'sentence' => 'Interuro', 'story' => 'Inkuru', 'card' => 'Ikarita'],
    'status' => ['draft' => 'Igishushanyo', 'in_review' => 'Gisuzumwa', 'approved' => 'Cyemejwe', 'published' => 'Cyatangajwe', 'retired' => 'Cyahagaritswe'],

    'media' => [
        'size' => 'Dosiye irimo ubusa cyangwa irenze ingano. Amashusho agera kuri MB 2 n\'amajwi agera kuri MB 5.',
        'type' => 'Ubu bwoko bwa dosiye ntibwemewe. Koresha ishusho ya PNG, JPEG cyangwa WebP, cyangwa amajwi ya MP3, OGG, WAV cyangwa M4A.',
        'rejected' => 'Dosiye ntiyatsinze igenzura ry\'umutekano kandi ntiyabitswe.',
        'scan_unavailable' => 'Dosiye ntiyashoboye kugenzurwa ubu, bityo ntiyabitswe. Ongera ugerageze nyuma.',
        'corrupt' => 'Dosiye ntishoboye gusomwa nk\'ishusho yemewe.',
        'dimensions' => 'Ishusho irarenze. Ntarengwa ni pikiseli 4096 kuri 4096.',
        'already_attached' => 'Iyi dosiye isanzwe ifatanye n\'iyi verisiyo.',
        'choose' => 'Banza uhitemo dosiye.',
    ],

    'errors' => [
        'wrong_state' => 'Ibyo ntibishoboka mu gihe verisiyo ari :status.',
        'no_wording' => 'Ongeraho amagambo mu rurimi rumwe nibura mbere yo kohereza gusuzumwa.',
        'media_incomplete' => 'Buri shusho ikeneye ibisobanuro, kandi buri jwi rikeneye ururimi.',
        'own_wording' => 'Wanditse aya magambo, bityo undi muntu agomba kuyasuzuma.',
        'unreviewed_wording' => 'Buri rurimi rugomba gusuzumwa mbere yo kwemezwa.',
        'approver_involved' => 'Uwayanditse, uwayohereje gusuzumwa, n\'uwanditse amagambo yayo ntibashobora kuyemeza.',
        'open_version' => 'Hari verisiyo isanzwe irimo gukorwa kuri iki kintu.',
        'bad_skills' => 'Ubumenyi bumwe cyangwa bwinshi muri ubwo ntibushobora gukoreshwa.',
    ],

    'languages' => [
        'title' => 'Indimi',
        'intro' => 'Indimi urubuga ruzi, n\'icyo buri rurimi rukoreshwa. Gushyiraho ururimi rw\'ibikubiye mu masomo, rw\'imyigishirize cyangwa rw\'amajwi ni icyemezo gifatwa ku bushake: nta rurimi rwashyizweho mbere. Ururimi rw\'imbuga rugenwa na porogaramu.',
        'language' => 'Ururimi', 'interface' => 'Imbuga', 'content' => 'Ibikubiye mu masomo', 'instruction' => 'Ururimi rw\'imyigishirize', 'audio' => 'Amajwi',
        'enabled' => 'Rwemewe', 'disabled' => 'Ntirwemewe', 'yes' => 'Yego', 'no' => 'Oya',
        'saved' => 'Byabitswe.', 'added' => 'Ururimi rwongeweho.', 'add' => 'Ongeraho ururimi', 'code' => 'Kode y\'ururimi', 'code_hint' => 'Inyuguti ntoya ebyiri cyangwa eshatu, urugero sw.', 'native_name' => 'Izina mu rurimi rwarwo',
    ],

    'library' => [
        'title' => 'Ibikubiye mu masomo',
        'intro' => 'Inyuguti, amagambo, amashusho, imibare n\'interuro, byandikirwa kandi bigasuzumirwa hano mbere y\'uko hagira ubikoresha. Verisiyo zatangajwe ntizihinduka.',
        'none' => 'Nta kintu kirabaho.', 'all' => 'Byose', 'type' => 'Ubwoko', 'status' => 'Imiterere',
        'new_item' => 'Ikintu gishya cy\'ubwoko', 'create' => 'Kora ikintu',
    ],

    'item' => [
        'versions' => 'Verisiyo', 'workflow' => 'Gusuzuma no gutangaza',
        'rules' => 'Uwanditse amagambo ntashobora kuyasuzuma, kandi uwabikoze cyangwa uwabyohereje ntashobora kubyemeza. Verisiyo zatangajwe zirahagarara: kugira ngo uhindure imwe, kora verisiyo nshya.',
        'submit' => 'Ohereza gusuzumwa', 'approve' => 'Emeza', 'return' => 'Subiza inyuma ngo bihindurwe', 'publish' => 'Tangaza', 'retire' => 'Hagarika',
        'new_version' => 'Kora verisiyo nshya', 'publish_confirm' => 'Gutangaza iyi verisiyo? Ntishobora guhindurwa nyuma.', 'retire_confirm' => 'Guhagarika iyi verisiyo?',
        'wording' => 'Amagambo', 'no_wording' => 'Nta magambo araboneka.', 'language' => 'Ururimi', 'title' => 'Umutwe', 'body' => 'Inyandiko (si ngombwa)', 'pronunciation' => 'Uko bivugwa',
        'save_wording' => 'Bika amagambo', 'edit' => 'Hindura', 'remove' => 'Kuraho', 'review' => 'Emeza ko yasuzumwe', 'reviewed' => 'Yasuzumwe', 'unreviewed' => 'Ntirasuzumwa',
        'no_content_languages' => 'Nta rurimi rw\'ibikubiye mu masomo ruremerwa. Saba umuyobozi kurushyiraho ku rupapuro rw\'indimi.',
        'media' => 'Amashusho n\'amajwi', 'no_media' => 'Nta shusho cyangwa jwi riraboneka.', 'upload' => 'Ongeraho ishusho cyangwa dosiye y\'amajwi',
        'upload_hint' => 'Amashusho ya PNG, JPEG cyangwa WebP agera kuri MB 2, cyangwa amajwi ya MP3, OGG, WAV cyangwa M4A agera kuri MB 5. Amashusho arongera akabikwa kugira ngo ibihishe bivanwemo.',
        'alt_text' => 'Ibisobanuro by\'ishusho (alt text)', 'alt_hint' => 'Birakenewe ku mashusho. Sobanura ibyo yerekana ku muntu utabasha kureba.',
        'audio_language' => 'Ururimi rw\'amajwi (rurakenewe ku majwi)', 'attach' => 'Ohereza kandi uhuze', 'audio_in' => 'Amajwi mu rurimi rwa :locale',
        'skills' => 'Ubumenyi bw\'integanyanyigisho', 'save_skills' => 'Bika ubumenyi', 'no_skills_available' => 'Nta bumenyi bw\'integanyanyigisho buraboneka.',
        'skills_locked' => 'Ubumenyi bushobora guhindurwa gusa mu gihe verisiyo nshya ari igishushanyo.',
        'flash' => [
            'saved' => 'Amagambo yabitswe.', 'removed' => 'Amagambo yakuweho.', 'media_added' => 'Dosiye yoherejwe kandi ihujwe.', 'media_removed' => 'Dosiye yakuweho.',
            'skills_saved' => 'Ubumenyi bwabitswe.', 'submitted' => 'Byoherejwe gusuzumwa.', 'reviewed' => 'Byemejwe ko byasuzumwe.', 'approved' => 'Byemejwe.',
            'returned' => 'Byasubijwe ku gishushanyo.', 'published' => 'Byatangajwe.', 'retired' => 'Byahagaritswe.', 'new_version' => 'Verisiyo nshya y\'igishushanyo yakozwe.',
        ],
    ],
];
