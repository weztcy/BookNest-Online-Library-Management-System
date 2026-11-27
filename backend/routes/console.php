<?php

use App\Services\Circulation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('library:tick', function () {
    app(Circulation::class)->tick();
    $this->info('Reservasi, jatuh tempo, dan pengingat telah diperiksa.');
});
Schedule::command('library:tick')->everyMinute()->withoutOverlapping();
