<?php

declare(strict_types=1);

// INTERFACE-language strings for sign-in screens (English source text).

return [
    'failed' => 'These details do not match our records, or the account is not active.',
    'password' => 'The password is incorrect.',
    'throttle' => 'Too many sign-in attempts. Please try again in :seconds seconds.',
    'back_to_login' => 'Back to sign in',

    'fields' => [
        'email' => 'Email address',
        'password' => 'Password',
    ],

    'login' => [
        'title' => 'Sign in',
        'remember' => 'Keep me signed in on this device',
        'submit' => 'Sign in',
        'forgot' => 'Forgot your password?',
    ],

    'forgot' => [
        'title' => 'Reset your password',
        'intro' => 'Enter your email address and we will send you a link to choose a new password.',
        'submit' => 'Send reset link',
        'sent' => 'If that address belongs to an account, a reset link is on its way.',
    ],

    'reset' => [
        'title' => 'Choose a new password',
        'new_password' => 'New password',
        'confirm' => 'Confirm new password',
        'hint' => 'At least 12 characters.',
        'submit' => 'Save password',
    ],
];
