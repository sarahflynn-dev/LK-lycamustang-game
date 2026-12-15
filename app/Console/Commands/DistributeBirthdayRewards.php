<?php

namespace App\Console\Commands;

use App\Facades\Notifications;
use App\Facades\Settings;
use App\Models\Item\Item;
use App\Models\Item\ItemLog;
use App\Models\User\User;
use App\Services\InventoryManager;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DistributeBirthdayRewards extends Command {
    /*
    |--------------------------------------------------------------------------
    | Birthday Rewards (extension by CH3RVB and Moif)
    |--------------------------------------------------------------------------
    |
    | On the first of each month, gives every user whose birthday is in that month
    | the item set in the "birthday_item" site setting, with a notification.
    | Users who hide their birthday from everyone are left out. Each user gets
    | at most one birthday gift a month, even if the command runs twice.
    |
    */

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'distribute-birthday-rewards';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gives this month\'s birthday users the birthday item.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $item = Item::find(Settings::get('birthday_item'));
        if (!$item) {
            $this->info('No birthday item is set (site setting "birthday_item"), so no gifts were given.');

            return 0;
        }

        $now = Carbon::now();
        $users = User::visible()->whereNotNull('birthday')->whereMonth('birthday', $now->month)->get();
        $given = 0;

        foreach ($users as $user) {
            // Users who hide their birthday from everyone don't get one
            if (!$user->settings || $user->settings->birthday_setting < 1) {
                continue;
            }
            // Only one gift a month
            $alreadyGiven = ItemLog::where('recipient_type', 'User')->where('recipient_id', $user->id)
                ->where('log_type', self::LOG_TYPE)
                ->whereYear('created_at', $now->year)->whereMonth('created_at', $now->month)
                ->exists();
            if ($alreadyGiven) {
                continue;
            }

            try {
                if (!(new InventoryManager)->creditItem(null, $user, self::LOG_TYPE, [
                    'data'  => 'Happy Birthday, '.$user->name.'!',
                    'notes' => null,
                ], $item, 1)) {
                    $this->error('Couldn\'t give '.$user->name.' their birthday item.');
                    continue;
                }

                Notifications::create('BIRTHDAY_REWARDED', $user, [
                    'user_name' => $user->name,
                ]);
                $given++;
            } catch (\Exception $e) {
                $this->error('Couldn\'t give '.$user->name.' their birthday item: '.$e->getMessage());
            }
        }

        $this->info('Birthday gifts given: '.$given.'.');

        return 0;
    }

    /**
     * The log type the gifts are recorded under.
     */
    public const LOG_TYPE = 'Birthday Reward';
}
