<?php

declare(strict_types=1);

// INTERFACE-language strings for the signed-in portal (English source text).

return [
    'select' => 'Choose…',

    'nav' => [
        'label' => 'Portal navigation',
        'dashboard' => 'Home',
        'schools' => 'Schools',
        'years' => 'Academic years',
        'classes' => 'Classes',
        'children' => 'My children',
        'curriculum' => 'Curriculum',
        'curriculum_manage' => 'Manage curriculum',
        'content' => 'Learning content',
        'languages' => 'Languages',
        'learn' => 'Learn together',
        'activities' => 'Activities',
        'my_classes' => 'My classes',
        'logout' => 'Sign out',
    ],

    'status' => ['active' => 'Active', 'suspended' => 'Suspended'],

    'dashboard' => [
        'title' => 'Home',
        'welcome' => 'Welcome, :name',
        'school_title' => 'School',
        'working_in' => 'You are working in:',
        'no_access' => 'Your account is not linked to a school yet. Ask your school administrator or the AkabaGO team.',
        'choose' => 'Choose a school to start working.',
        'switch_label' => 'School',
        'switch_button' => 'Switch school',
        'audited_note' => 'Switching into a school is recorded in the audit log.',
        'in_development' => 'AkabaGO is being built in phases. Learner profiles, assessments and activities are not available yet.',
    ],

    'schools' => [
        'title' => 'Schools',
        'intro' => 'Onboard schools and see which are active. School staff are added separately.',
        'list_title' => 'All schools',
        'empty' => 'No schools yet.',
        'create_title' => 'Add a school',
        'create_button' => 'Add school',
        'created' => 'School added.',
        'code_hint' => 'Optional. Use the official school code only if you have it.',
        'fields' => ['name' => 'School name', 'type' => 'Type', 'code' => 'School code', 'email' => 'Contact email', 'phone' => 'Contact phone'],
        'types' => ['public' => 'Public', 'government_aided' => 'Government-aided', 'private' => 'Private', 'community' => 'Community', 'other' => 'Other'],
    ],

    'years' => [
        'title' => 'Academic years',
        'intro' => 'Set up your school year and its terms. Only one year can be the current year.',
        'list_title' => 'Years and terms',
        'empty' => 'No academic years yet.',
        'current' => 'Current',
        'create_title' => 'Add an academic year',
        'create_button' => 'Save academic year',
        'created' => 'Academic year saved.',
        'terms_title' => 'Terms',
        'add_term' => 'Add a term',
        'remove_term' => 'Remove this term',
        'fields' => ['name' => 'Year name', 'starts' => 'Starts', 'ends' => 'Ends', 'current' => 'This is the current year', 'term_name' => 'Term name'],
    ],

    'classes' => [
        'title' => 'Classes',
        'list_title' => 'Classes in this school',
        'empty' => 'No classes yet.',
        'create_title' => 'Add a class',
        'create_button' => 'Add class',
        'created' => 'Class added.',
        'no_years' => 'Add an academic year first.',
        'no_grades' => 'No class levels have been set up yet. They come from verified curriculum documents and are configured by the AkabaGO team.',
        'capacity_of' => 'up to :count learners',
        'teachers' => 'Teachers',
        'none' => 'none yet',
        'assign_label' => 'Teacher to assign',
        'choose_teacher' => 'Choose a teacher…',
        'assign_button' => 'Assign',
        'teacher_assigned' => 'Teacher assigned.',
        'fields' => ['year' => 'Academic year', 'grade' => 'Class level', 'name' => 'Class name', 'stream' => 'Stream (optional)', 'capacity' => 'Capacity (optional)'],
    ],

    'my_classes' => [
        'title' => 'My classes',
        'intro' => 'The classes you are currently assigned to.',
        'empty' => 'You are not assigned to any class yet. Ask your school administrator.',
    ],
];
