<?php

namespace App\Console\Commands;

use App\Services\SightingService;
use Illuminate\Console\Command;

class ReleaseSightings extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release-sightings';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Moves this week\'s wild mustangs from the pool into the Sightings feed.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(SightingService $service) {
        $this->info('Sightings released: '.$service->releaseSightings());

        return 0;
    }
}
