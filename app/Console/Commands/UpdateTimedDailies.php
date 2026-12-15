<?php

namespace App\Console\Commands;

use App\Models\Daily\Daily;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UpdateTimedDailies extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update-timed-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Opens timed dailies when they start and closes them when they end (Dailies extension).';

    /**
     * Execute the console command.
     */
    public function handle() {
        $now = Carbon::now();

        // Open the ones whose time has come
        Daily::where('is_timed_daily', 1)->where('is_active', 0)
            ->where('start_at', '<=', $now)
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $now))
            ->update(['is_active' => 1]);

        // Close the ones that haven't started or have ended
        Daily::where('is_timed_daily', 1)->where('is_active', 1)
            ->where(fn ($q) => $q->where('start_at', '>', $now)->orWhere('end_at', '<', $now))
            ->update(['is_active' => 0]);

        return 0;
    }
}
