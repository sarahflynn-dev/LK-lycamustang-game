<?php

namespace App\Console;

use App\Services\GameSetup;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;

class Kernel extends ConsoleKernel {
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule) {
        // Admin > Game Setup reads this to tell whether the server's cron job works
        $schedule->call(fn () => Cache::forever(GameSetup::SCHEDULE_KEY, now()->getTimestamp()))
            ->everyMinute();
        $schedule->command('check-news')
            ->everyMinute();
        $schedule->command('check-sales')
            ->everyMinute();
        $schedule->exec('rm public/images/avatars/*.tmp')
            ->daily();
        $schedule->command('release-sightings')
            ->weeklyOn(1, '00:00');
        $schedule->command('return-expired-sightings')
            ->hourly();
        $schedule->command('send-staff-alerts')
            ->everyMinute()->withoutOverlapping(10);
        $schedule->command('update-extension-tracker')
            ->daily();
        $schedule->command('update-staff-reward-actions')
            ->daily();
        $schedule->command('distribute-birthday-rewards')
            ->monthly();
        $schedule->command('update-timed-daily')
            ->everyMinute();
        $schedule->command('reward-ranks')
            ->daily()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands() {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
