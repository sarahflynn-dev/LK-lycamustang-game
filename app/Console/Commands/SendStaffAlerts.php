<?php

namespace App\Console\Commands;

use App\Services\StaffAlertService;
use Illuminate\Console\Command;

class SendStaffAlerts extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send-staff-alerts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tells staff about new approvals, by email or on their phones.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(StaffAlertService $service) {
        $this->info('Alerts sent: '.$service->sendNew());

        return 0;
    }
}
