<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        // Exécutez la commande toutes les 5 minutes
        // $schedule->command('git:pull-update')->everyFiveMinutes();
        $schedule->command('check:run')->everyMinute()->withoutOverlapping();

        // Enhance articles periodically
        $schedule->command('articles:enhance')->hourly()->withoutOverlapping();

        // Generate a new news article daily
        $schedule->command('articles:generate-news')->dailyAt('09:00');

        // SEO Auto Optimize
        $schedule->command('seo:optimize')->dailyAt('03:00');


        // Run Scheduled Workflows (check every minute for workflows due to run)
        $schedule->command('workflows:run-scheduled')->everyMinute()->withoutOverlapping();

        // Prune old session recordings daily
        $schedule->command('session:prune')->daily();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
