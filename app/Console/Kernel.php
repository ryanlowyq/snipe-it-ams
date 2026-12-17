<?php

namespace App\Console;

use App\Models\Setting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        if (Setting::getSettings()?->alerts_enabled === 1) {
            $schedule->command('ams:inventory-alerts')->daily();
            $schedule->command('ams:expiring-alerts')->daily();
            $schedule->command('ams:expected-checkin')->daily();
            $schedule->command('ams:upcoming-audits')->daily();
        }
        $schedule->command('ams:backup')->weekly();
        $schedule->command('backup:clean')->daily();
        $schedule->command('auth:clear-resets')->everyFifteenMinutes();
        $schedule->command('saml:clear_expired_nonces')->weekly();

        $schedule->command('ams:pull-inventory')
            ->daily()
            ->withoutOverlapping();

        // Push runs a few hours offset from the pull so the two
        // don't stack on a single Laravel scheduler tick if a slow
        // adapter's pull runs long.
        $schedule->command('ams:push-inventory')
            ->dailyAt('03:00')
            ->withoutOverlapping();

        // Deletes pending / rejected MCP OAuth clients older than 30
        // days
        $schedule->command('ams:prune-pending-oauth-clients')
            ->dailyAt('03:15')
            ->withoutOverlapping();
    }

    /**
     * This method is required by Laravel to handle any console routes
     * that are defined in routes/console.php.
     */
    protected function commands()
    {
        require base_path('routes/console.php');
        $this->load(__DIR__.'/Commands');
    }
}
