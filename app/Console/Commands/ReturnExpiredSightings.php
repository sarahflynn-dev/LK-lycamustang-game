<?php

namespace App\Console\Commands;

use App\Services\SightingService;
use Illuminate\Console\Command;

class ReturnExpiredSightings extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'return-expired-sightings';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Returns caught mustangs that weren\'t drawn in time to the Sightings feed, and reminds players who are nearly out of time.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(SightingService $service) {
        [$returned, $warned] = $service->checkDeadlines();
        $this->info('Returned: '.$returned.'. Reminded: '.$warned.'.');

        return 0;
    }
}
