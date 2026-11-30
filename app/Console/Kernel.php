<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Console\Commands\ThemeCreateCommand;
use App\Console\Commands\ThemeGenerateCommand;
use App\Console\Commands\ThemeTestCommand;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        ThemeCreateCommand::class,
        ThemeGenerateCommand::class,
        ThemeTestCommand::class,
    ];
    
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        // Needs the server cron: * * * * * php artisan schedule:run
        $schedule->command('reviews:send-requests')->dailyAt('11:00')->timezone('Asia/Baku')->withoutOverlapping();
        // «Приведи друга»: expire old bonuses (fallback without cron: once a day when an admin opens the program pages)
        $schedule->command('referral:expire-rewards')->dailyAt('03:10')->timezone('Asia/Baku')->withoutOverlapping();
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
