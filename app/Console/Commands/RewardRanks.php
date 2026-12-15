<?php

namespace App\Console\Commands;

use App\Services\RankRewardService;
use Illuminate\Console\Command;

class RewardRanks extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reward-ranks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gives out rank rewards that are due (Rank Rewards extension).';

    /**
     * Execute the console command.
     */
    public function handle() {
        $count = (new RankRewardService)->giveDueRewards();
        $this->info('Credited '.$count.' rank reward'.($count == 1 ? '' : 's').'.');
    }
}
