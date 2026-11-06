<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('school:backup')
            ->dailyAt('23:00')
            ->withoutOverlapping();

        $schedule->command('backup:clean --disable-notifications')
            ->dailyAt('23:30')
            ->withoutOverlapping();

        $schedule->command('school:alerts')
            ->dailyAt('06:00')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
