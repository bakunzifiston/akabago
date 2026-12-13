<?php

declare(strict_types=1);

// INTERFACE-language strings for activities, the learner player and learner mode (English source text).
// Strings the CHILD sees (activities.player.*, activities.learner.*) are shown in the language the adult chose
// for the child when that language is also an interface language.

return [
    'types' => ['picture_to_word' => 'See a picture, choose the word', 'listen_and_choose' => 'Hear a word, choose the picture'],
    'status' => ['draft' => 'Draft', 'published' => 'Published', 'retired' => 'Retired'],

    'errors' => [
        'bad_items' => 'One or more of those items cannot be used. Only items with a published version can be chosen.',
        'open_version' => 'There is already a draft version of this activity.',
        'not_draft' => 'That can only be done while the version is a draft.',
        'not_published' => 'Only a published version can be retired.',
        'publisher_involved' => 'The person who created or last edited this activity cannot publish it. Ask a colleague.',
        'not_playable' => 'This activity cannot be played yet. It needs a title in an enabled content language, and enough items that have the pictures, words or audio this type needs in that same language.',
        'no_such_child' => 'You can only choose a child you look after.',
        'bad_language' => 'Choose one of the enabled content languages.',
        'not_in_learner_mode' => 'Learner mode has ended. Ask a grown-up to start it again.',
        'rejected' => 'This could not be saved.',
        'out_of_date' => 'This activity was updated. Please open it again.',
    ],

    'pin' => [
        'set_title' => 'Choose a grown-up PIN',
        'set_text' => 'Before handing a device to a child you need a PIN. It is the only way out of learner mode, so keep it to yourself.',
        'password' => 'Your account password',
        'new' => 'New PIN',
        'confirm' => 'Repeat the PIN',
        'format' => '4 to 6 digits.',
        'save' => 'Save PIN',
        'saved' => 'PIN saved.',
        'label' => 'Grown-up PIN',
        'format_error' => 'The PIN must be 4 to 6 digits.',
        'required_first' => 'Set a PIN first.',
        'wrong' => 'That PIN is not right.',
        'too_many' => 'Too many tries. Please wait :seconds seconds.',
        'left' => 'Learner mode has ended.',
    ],

    'learn' => [
        'title' => 'Learn together',
        'intro' => 'Choose a child and the language for their activities, then hand over the device. The child can only use the activities. You need your PIN to come back.',
        'no_children' => 'You have no children registered yet.',
        'no_languages' => 'No content language is enabled yet, so there is nothing to play. An administrator can enable one on the Languages page.',
        'child' => 'Child',
        'language' => 'Language of the activities',
        'language_hint' => 'This is only for this session. It does not change anything about your child\'s profile.',
        'start' => 'Start learner mode',
        'how_to_leave' => 'To leave learner mode, tap "Grown-ups" and enter your PIN.',
    ],

    'learner' => [
        'grownups' => 'Grown-ups',
        'home_title' => 'Let\'s play',
        'hello' => 'Hello, :name!',
        'pick' => 'Pick something to play.',
        'none' => 'There is nothing to play in this language yet.',
    ],

    'player' => [
        'listen' => 'Listen',
        'try_again' => 'Try another one',
        'great' => 'Great!',
        'all_done' => 'All done!',
        'done_text' => 'Well done for practising today.',
        'back' => 'Back',
        'question' => 'Question',
        'of' => 'of',
        'audio_missing' => 'The sound could not be played.',
        'needs_js' => 'This activity needs JavaScript to be turned on.',
    ],

    'exit' => [
        'title' => 'Grown-ups',
        'intro' => 'Enter your PIN to leave learner mode.',
        'button' => 'Leave learner mode',
        'back' => 'Back to the activities',
    ],

    'library' => [
        'title' => 'Activities',
        'intro' => 'Activities turn published learning content into something a child can play. Each is reviewed by a second person before children can use it.',
        'new' => 'New activity of type',
        'create' => 'Create activity',
        'none' => 'No activities yet.',
    ],

    'editor' => [
        'publish' => 'Publish', 'publish_confirm' => 'Publish this version? Children will be able to play it, and it cannot be changed afterwards.',
        'retire' => 'Retire', 'retire_confirm' => 'Retire this version? Children will no longer see it.',
        'new_version' => 'Create a new version',
        'rules' => 'A second person must publish: the author or last editor cannot. Published versions are frozen. To change one, create a new version.',
        'playable_none' => 'Not playable yet in any language.',
        'playable_in' => 'Playable in: :languages.',
        'items' => 'Content items', 'options' => 'Answers shown per question', 'options_hint' => 'Between 2 and 4. You need at least this many usable items.',
        'choose_items' => 'Choose items (only published items appear)', 'no_items' => 'No published content items yet.', 'save' => 'Save choices',
        'items_count' => ':count items, :options answers per question.',
        'titles' => 'Title and instructions', 'instructions' => 'Instructions (optional)', 'save_title' => 'Save title',
        'flash' => [
            'structure_saved' => 'Saved.', 'translation_saved' => 'Title saved.', 'published' => 'Published. Children can now play it.',
            'retired' => 'Retired.', 'new_version' => 'New draft version created.',
        ],
    ],

    'practice' => [
        'title' => 'Practice',
        'none' => 'No practice yet.',
        'summary' => 'Played :count time(s). Last played on :date.',
        'questions' => ':count questions',
        'stopped' => 'stopped early',
    ],
];
