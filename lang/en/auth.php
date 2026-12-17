<?php

declare(strict_types=1);

// INTERFACE-language strings for sign-in screens (English source text).

return [
    'failed' => 'These details do not match our records, or the account is not active.',
    'password' => 'The password is incorrect.',
    'throttle' => 'Too many sign-in attempts. Please try again in :seconds seconds.',
    'two_factor' => [
        'title' => 'Enter your security code',
        'intro' => 'Open your authenticator app and type the 6-digit code.',
        'code' => 'Code from your app',
        'use_recovery' => 'Lost your phone? Use a recovery code',
        'recovery_code' => 'Recovery code',
        'submit' => 'Continue',
    ],
    'confirm' => ['title' => 'Confirm your password', 'submit' => 'Confirm'],
    'back_to_login' => 'Back to sign in',

    'fields' => [
        'email' => 'Email address',
        'password' => 'Password',
    ],

    'show_password' => 'Show password',
    'hide_password' => 'Hide password',
    'working' => 'Please wait…',

    'login' => [
        'welcome' => 'Welcome back',
        'subtitle' => 'Sign in to your AkabaGO workspace.',
        'secure_note' => 'Your sign-in is protected. We never show or email your password.',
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

    'reset_mail' => [
        'subject' => 'Reset your AkabaGO password',
        'greeting' => 'Hello,',
        'intro' => 'We received a request to reset the password for your AkabaGO account.',
        'action' => 'Choose a new password',
        'expires' => 'This link works for :count minutes and can be used once.',
        'ignore' => 'If you did not ask for this, you can ignore this email. Your password will not change.',
    ],

    'reset' => [
        'title' => 'Choose a new password',
        'new_password' => 'New password',
        'confirm' => 'Confirm new password',
        'hint' => 'At least 12 characters.',
        'submit' => 'Save password',
    ],
];
