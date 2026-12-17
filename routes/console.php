<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Queued emails are encrypted, but a failed one still holds a one-time link and an address. Keep them briefly.
Schedule::command('queue:prune-failed --hours=72')->daily();

// In-app notifications are short-lived: read ones go after 90 days, unread ones after 180.
Schedule::call(function (): void {
    DB::table('notifications')->where(fn ($q) => $q->whereNotNull('read_at')->where('read_at', '<', now()->subDays(90)))
        ->orWhere('created_at', '<', now()->subDays(180))->delete();
})->name('prune-notifications')->daily();
