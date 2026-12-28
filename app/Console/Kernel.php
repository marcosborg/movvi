<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('expenses:remind')->dailyAt('08:00')->withoutOverlapping(60);
        $schedule->command('calendar:check')->hourly();
        $schedule->command('driver-alerts:check')->daily();
        $schedule->command('conta-azul:sync-expenses')->daily();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        Artisan::command('calendar:check', function () {
            Artisan::call("calendar:send");
        });

        require base_path('routes/console.php');
    }
}
