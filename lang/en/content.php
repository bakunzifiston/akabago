<?php

declare(strict_types=1);

// INTERFACE-language strings for learning content screens (English source text).
// The learning content itself is NOT here: it is stored in the database, per version and per language.

return [
    'types' => ['letter' => 'Letter', 'word' => 'Word', 'picture' => 'Picture', 'number' => 'Number', 'sentence' => 'Sentence', 'story' => 'Story', 'card' => 'Card'],
    'status' => ['draft' => 'Draft', 'in_review' => 'In review', 'approved' => 'Approved', 'published' => 'Published', 'retired' => 'Retired'],

    'media' => [
        'size' => 'The file is empty or too large. Images may be up to 2 MB and audio up to 5 MB.',
        'type' => 'This kind of file is not accepted. Use a PNG, JPEG or WebP image, or MP3, OGG, WAV or M4A audio.',
        'rejected' => 'The file did not pass the safety checks and was not stored.',
        'scan_unavailable' => 'The file could not be safety-checked right now, so it was not stored. Please try again later.',
        'corrupt' => 'The file could not be read as a valid image.',
        'dimensions' => 'The image is too large. The most allowed is 4096 by 4096 pixels.',
        'already_attached' => 'This file is already attached to this version.',
        'choose' => 'Choose a file first.',
    ],

    'errors' => [
        'wrong_state' => 'That is not possible while the version is :status.',
        'no_wording' => 'Add wording in at least one language before sending for review.',
        'media_incomplete' => 'Every image needs alt text and every audio file needs a language.',
        'own_wording' => 'You wrote this wording, so someone else must review it.',
        'unreviewed_wording' => 'Every language must be reviewed before approval.',
        'approver_involved' => 'The author, the person who sent it for review, and anyone who wrote its wording cannot approve it.',
        'open_version' => 'There is already a version in progress for this item.',
        'bad_skills' => 'One or more of those skills cannot be used.',
    ],

    'languages' => [
        'title' => 'Languages',
        'intro' => 'Which languages the platform knows, and what each is used for. Enabling a language for content, instruction or audio is a deliberate decision: nothing is enabled by default. The interface setting is fixed by the application.',
        'language' => 'Language', 'interface' => 'Interface', 'content' => 'Learning content', 'instruction' => 'Language of instruction', 'audio' => 'Audio',
        'enabled' => 'Enabled', 'disabled' => 'Off', 'yes' => 'Yes', 'no' => 'No',
        'saved' => 'Saved.', 'added' => 'Language added.', 'add' => 'Add a language', 'code' => 'Language code', 'code_hint' => 'Two or three lowercase letters, for example sw.', 'native_name' => 'Name in that language',
    ],

    'library' => [
        'title' => 'Learning content',
        'intro' => 'Letters, words, pictures, numbers and sentences, written and reviewed here before anything uses them. Published versions never change.',
        'none' => 'No content yet.', 'all' => 'All', 'type' => 'Type', 'status' => 'Status',
        'new_item' => 'New item of type', 'create' => 'Create item',
    ],

    'item' => [
        'versions' => 'Versions', 'workflow' => 'Review and publishing',
        'rules' => 'The person who wrote the words cannot review them, and the author or submitter cannot approve. Published versions are frozen: to change one, create a new version.',
        'submit' => 'Send for review', 'approve' => 'Approve', 'return' => 'Send back for changes', 'publish' => 'Publish', 'retire' => 'Retire',
        'new_version' => 'Create a new version', 'publish_confirm' => 'Publish this version? It cannot be changed afterwards.', 'retire_confirm' => 'Retire this version?',
        'wording' => 'Wording', 'no_wording' => 'No wording yet.', 'language' => 'Language', 'title' => 'Title', 'body' => 'Text (optional)', 'pronunciation' => 'Pronunciation hint',
        'save_wording' => 'Save wording', 'edit' => 'Edit', 'remove' => 'Remove', 'review' => 'Mark as reviewed', 'reviewed' => 'Reviewed', 'unreviewed' => 'Not reviewed',
        'no_content_languages' => 'No content language is enabled yet. Ask an administrator to enable one on the Languages page.',
        'media' => 'Pictures and audio', 'no_media' => 'No media yet.', 'upload' => 'Add a picture or audio file',
        'upload_hint' => 'PNG, JPEG or WebP images up to 2 MB, or MP3, OGG, WAV or M4A audio up to 5 MB. Images are re-saved to remove hidden data.',
        'alt_text' => 'Description of the picture (alt text)', 'alt_hint' => 'Required for pictures. Describe what it shows for someone who cannot see it.',
        'audio_language' => 'Language of the audio (required for audio)', 'attach' => 'Upload and attach', 'audio_in' => 'Audio in :locale',
        'skills' => 'Curriculum skills', 'save_skills' => 'Save skills', 'no_skills_available' => 'No curriculum skills are available yet.',
        'skills_locked' => 'Skills can be changed only while the newest version is a draft.',
        'flash' => [
            'saved' => 'Wording saved.', 'removed' => 'Wording removed.', 'media_added' => 'File uploaded and attached.', 'media_removed' => 'File detached.',
            'skills_saved' => 'Skills saved.', 'submitted' => 'Sent for review.', 'reviewed' => 'Marked as reviewed.', 'approved' => 'Approved.',
            'returned' => 'Sent back to draft.', 'published' => 'Published.', 'retired' => 'Retired.', 'new_version' => 'New draft version created.',
        ],
    ],
];
