<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes projects, articles, and comments that have been in the trash for 30 days, with their images
// (Portfolio::prunable(), Blog::prunable(), and BlogComment::prunable()).
// Runs while `php artisan schedule:work` is running, or from a cron entry for `php artisan schedule:run`.
Schedule::command('model:prune')->daily();
