<?php

namespace App\Services;

use App\Facades\Settings;
use App\Helpers\Game;
use App\Models\Item\Item;
use App\Models\Mustang\GenoPreset;
use App\Models\Rarity;
use App\Models\User\User;
use App\Models\User\UserItem;
use Illuminate\Support\Facades\DB;

class ImportService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Import Service
    |--------------------------------------------------------------------------
    |
    | Trades Certificates for new Genos: a random one, or a custom one within
    | the limits that staff set.
    |
    */

    /**
     * Gets the item that imports cost, or null if they're closed.
     *
     * @return Item|null
     */
    public static function certificate() {
        return Item::find((int) Settings::get('certificate_item_id'));
    }

    /**
     * Counts the Certificates a user has free.
     *
     * @param User $user
     *
     * @return int
     */
    public static function owned($user) {
        $item = self::certificate();

        return $item ? UserItem::where('user_id', $user->id)->where('item_id', $item->id)->where('count', '>', 0)->get()->sum(fn ($stack) => max(0, $stack->availableQuantity)) : 0;
    }

    /**
     * Gets the limits of a custom import.
     *
     * @return array
     */
    public static function limits() {
        return [
            'rarity'      => Rarity::where('id', (int) Settings::get('import_rarity_id'))->value('sort'),
            'markings'    => Game::setting('import_markings'),
            'mutations'   => Game::setting('import_mutations'),
            'anomalies'   => Game::setting('import_anomalies'),
            'temperament' => null,
        ];
    }

    /**
     * Gets the limits of a random import.
     *
     * @return array
     */
    public static function randomLimits() {
        $preset = GenoPreset::find((int) Settings::get('import_preset_id'));

        return $preset ? $preset->limits : self::limits();
    }

    /**
     * Imports a random Geno.
     *
     * @param User $user
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    public function random($user) {
        return $this->import(Game::setting('import_random_cost'), 'a random import', $user, function ($generator) {
            return $generator->draw(self::randomLimits());
        });
    }

    /**
     * Imports a Geno the user designed.
     *
     * @param array $data see GenoGenerator::custom()
     * @param User  $user
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    public function custom($data, $user) {
        return $this->import(Game::setting('import_custom_cost'), 'a custom import', $user, fn ($generator) => $generator->custom($data, self::limits()));
    }

    /**
     * Spends Certificates and creates the Geno.
     *
     * @param int      $cost
     * @param string   $reason
     * @param User     $user
     * @param \Closure $draw   makes the horse, given the generator
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    private function import($cost, $reason, $user, $draw) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $item = self::certificate();
            if (!$item) {
                throw new \Exception('Imports are closed right now.');
            }

            $left = $cost;
            foreach (UserItem::where('user_id', $user->id)->where('item_id', $item->id)->where('count', '>', 0)->orderBy('id')->lockForUpdate()->get() as $stack) {
                $use = min($left, max(0, $stack->availableQuantity));
                if ($use && !(new InventoryManager)->debitStack($user, 'Used for Import', ['data' => 'Used for '.$reason], $stack, $use)) {
                    throw new \Exception('The '.$item->name.' couldn\'t be used. Please try again.');
                }
                $left -= $use;
            }
            if ($left > 0) {
                throw new \Exception('You need '.$cost.' '.$item->name.' for this, and have '.($cost - $left).'.');
            }

            $generator = new GenoGenerator;
            if (!$geno = $generator->grant($draw($generator), $user)) {
                throw new \Exception($generator->errors()->first() ?: 'The Geno couldn\'t be created.');
            }

            return $this->commitReturn($geno);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
