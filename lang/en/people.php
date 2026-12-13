<?php

declare(strict_types=1);

// INTERFACE-language strings for guardians, children and consent (English source text).
// The privacy notice itself is NOT here: it is a versioned database record (policy_documents).

return [
    'status' => [
        'invited' => 'Invited', 'activated' => 'Joined', 'declined' => 'Declined', 'expired' => 'Expired', 'cancelled' => 'Cancelled',
        'active' => 'Active', 'archived' => 'Archived', 'left' => 'Left', 'granted' => 'Agreed', 'withdrawn' => 'Withdrawn',
    ],

    'relationships' => ['mother' => 'Mother', 'father' => 'Father', 'grandparent' => 'Grandparent', 'guardian' => 'Legal guardian', 'other' => 'Other caregiver'],

    'fields' => [
        'display_name' => 'Name your child will be called in AkabaGO',
        'display_name_hint' => 'A first name or nickname is enough. Please do not use a full official name.',
        'birth_year' => 'Year of birth (optional)',
        'birth_month' => 'Month (optional)',
        'birth' => 'Born',
        'birth_hint' => 'We only keep the year and month, never the exact date.',
        'relationship' => 'Your relationship to the child',
    ],

    'invitation' => [
        'title' => 'Join your child\'s class',
        'intro' => ':school has invited you to enrol a child in :class.',
        'no_child_info' => 'The school has not given us any information about your child. You decide what to enter below, and nothing is created unless you agree.',
        'sign_in_first' => 'You already have an account. Please sign in to continue.',
        'step_account' => '1. Create your account',
        'your_name' => 'Your name',
        'continue' => 'Continue',
        'step_child' => '2. Your child\'s details',
        'child_hint' => 'Share only what is needed. You can change or delete this at any time.',
        'submit' => 'Agree and add my child',
        'decline' => 'No thanks, remove this invitation',
        'invalid_title' => 'This invitation cannot be used',
        'invalid' => 'This invitation link is not valid. It may have expired, been used already or been cancelled. Please ask the school to send a new one.',
        'declined_title' => 'Invitation removed',
        'declined_text' => 'The invitation has been removed and your email address has been erased from it. Nothing about any child was created.',
    ],

    'consent' => [
        'title' => 'What you agree to',
        'notice_title' => 'Privacy notice',
        'version' => 'Version :version',
        'draft_warning' => 'DRAFT, awaiting legal review',
        'learner_profile' => 'I am this child\'s parent or legal guardian, and I agree that AkabaGO may keep the details I enter above in a profile for my child.',
        'school_enrolment' => 'I agree that the teachers and administrators of :school who work with :class may see my child\'s name in that class.',
        'required' => 'You need to tick this to continue.',
        'withdraw_anytime' => 'You can withdraw your agreement, or delete your child\'s profile, at any time.',
        'unavailable' => 'Registering children is not available yet because the privacy notice has not been approved. Please try again later.',
        'purposes' => ['learner_profile' => 'Keep a profile for my child', 'school_enrolment' => 'Share my child\'s name with the class teachers'],
    ],

    'class' => [
        'learners' => 'Learners',
        'learners_note' => 'Only names chosen by guardians are shown here. Access is recorded.',
        'no_learners' => 'No children are enrolled yet. They appear here after a guardian accepts an invitation.',
        'invite_title' => 'Invite a guardian',
        'invite_note' => 'Enter the guardian\'s email address only. Do not enter any information about the child. The guardian adds that themselves after agreeing.',
        'guardian_email' => 'Guardian\'s email address',
        'send_invitation' => 'Send invitation',
        'invitations' => 'Invitations',
        'no_invitations' => 'No invitations yet.',
        'invited' => 'Invitation sent.',
        'cancel' => 'Cancel invitation',
        'cancelled' => 'Invitation cancelled and the email address erased.',
        'expires' => 'expires :date',
        'already_invited' => 'This address already has an open invitation for this class.',
    ],

    'children' => [
        'title' => 'My children',
        'intro' => 'Children you look after. Only you and the people you have agreed to can see them.',
        'empty' => 'You have no children here yet. Accept an invitation from your child\'s school to begin.',
    ],

    'child' => [
        'details' => 'Details',
        'school' => 'School and class',
        'no_school' => 'Not in a class.',
        'consents' => 'What you agreed to',
        'archived_note' => 'Consent was withdrawn. The school can no longer see this profile.',
        'rights_title' => 'Your choices',
        'withdraw_text' => 'Withdrawing your agreement removes your child from every class straight away. The school can no longer see them. You can still view the profile and delete it.',
        'withdraw_button' => 'Withdraw my agreement',
        'withdraw_confirm' => 'Remove my child from their class and withdraw my agreement?',
        'withdrawn' => 'Your agreement has been withdrawn and your child has left their class.',
        'delete_title' => 'Delete this profile for good',
        'delete_text' => 'This permanently erases your child\'s profile and class places. It cannot be undone. A record that you gave and withdrew agreement is kept, without your child\'s name.',
        'delete_type' => 'To confirm, type the name: :name',
        'delete_button' => 'Delete profile permanently',
        'delete_mismatch' => 'The name does not match.',
        'deleted' => 'The profile has been permanently deleted.',
    ],

    'invitation_mail' => [
        'subject' => ':school invites you to enrol your child',
        'greeting' => 'Hello,',
        'intro' => ':school has invited you to enrol a child in :class. The school has not shared any information about your child with us.',
        'action' => 'Open the invitation',
        'expires' => 'This link works for :days days and can be used once.',
        'ignore' => 'If you were not expecting this, you can ignore this email. Nothing will happen.',
    ],
];
