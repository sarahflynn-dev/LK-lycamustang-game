<?php

namespace App\Services\WorldExpansion;

use App\Models\Currency\Currency;
use App\Models\WorldExpansion\Faction;
use App\Models\WorldExpansion\FactionRankMember;
use App\Models\WorldExpansion\Location;
use App\Services\CurrencyManager;
use App\Services\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Settings;

/**
 * Sets the home location and faction of a user, mustang or handler
 * (any model using the HasWorldHome trait). "None" is always allowed.
 */
class HomeService extends Service {
    /**
     * Updates the home and/or faction ('home' / 'faction' keys of $data; 0 or empty for none).
     *
     * @param \App\Models\Model|\App\Models\User\User $model
     * @param array                                   $data
     * @param \App\Models\User\User                   $actor
     * @param bool                                    $asStaff whether the actor is changing it as staff
     *
     * @return bool
     */
    public function update($model, $data, $actor, $asStaff = false) {
        DB::beginTransaction();

        try {
            $type = $model->worldType();
            $changed = [];

            if (array_key_exists('home', $data)) {
                $id = (int) $data['home'] ?: null;
                if ($id != $model->home_id) {
                    $this->checkAllowed($model, 'home', $asStaff);
                    if ($id) {
                        $location = Location::find($id);
                        if (!$location || (!$location->is_active && !$asStaff) || !$location->{'is_'.$type.'_home'}) {
                            throw new \Exception('That location can\'t be home to '.self::NAMES[$type].'.');
                        }
                    }
                    $model->home_id = $id;
                    if (!$asStaff) {
                        $model->home_changed = Carbon::now();
                    }
                    $changed[] = 'home';
                }
            }

            if (array_key_exists('faction', $data)) {
                $id = (int) $data['faction'] ?: null;
                if ($id != $model->faction_id) {
                    $this->checkAllowed($model, 'faction', $asStaff);
                    if ($id) {
                        $faction = Faction::find($id);
                        if (!$faction || (!$faction->is_active && !$asStaff) || !$faction->{'is_'.$type.'_faction'}) {
                            throw new \Exception('That faction can\'t be joined by '.self::NAMES[$type].'.');
                        }
                    }
                    $model->faction_id = $id;
                    if (!$asStaff) {
                        $model->faction_changed = Carbon::now();
                    }
                    $changed[] = 'faction';

                    // Leaving a faction gives up any rank held in it, and any standing
                    FactionRankMember::where('member_type', $type)->where('member_id', $model->id)->delete();
                    $this->resetStanding($model);
                }
            }

            if ($changed) {
                $model->save();
                if ($asStaff && !$this->logAdminAction($actor, 'Updated '.ucfirst($type == 'character' ? 'mustang' : $type).' Home/Faction', 'Updated the '.implode(' and ', $changed).' of '.$model->displayName)) {
                    throw new \Exception('Failed to log admin action.');
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Throws unless the setting lets this person change the home / faction now.
     *
     * @param mixed  $model
     * @param string $what    'home' or 'faction'
     * @param bool   $asStaff
     */
    private function checkAllowed($model, $what, $asStaff) {
        $noun = $what == 'home' ? 'homes' : 'factions';
        $own = $what == 'home' ? $model->hasOwnHome : $model->hasOwnFaction;
        if (!$own) {
            throw new \Exception(ucfirst(self::NAMES[$model->worldType()]).' don\'t have their own '.$noun.'.');
        }
        if ($asStaff) {
            return;
        }
        if (!($what == 'home' ? $model->ownerSetsHome : $model->ownerSetsFaction)) {
            throw new \Exception('Only staff can change '.$noun.' for '.self::NAMES[$model->worldType()].'.');
        }
        if (!($what == 'home' ? $model->canChangeLocation : $model->canChangeFaction)) {
            throw new \Exception('You can\'t change this '.$what.' again yet.');
        }
    }

    /**
     * Removes all faction standing (the WE_faction_currency) from a user or mustang.
     *
     * @param mixed $model
     */
    private function resetStanding($model) {
        $currency = Currency::find((int) Settings::get('WE_faction_currency'));
        if (!$currency || !method_exists($model, 'getCurrencies')) {
            return;
        }
        $standing = $model->getCurrencies(true)->where('id', $currency->id)->first();
        if ($standing && $standing->quantity > 0 && !(new CurrencyManager)->debitCurrency($model, null, 'Changed Factions', 'Standing reset after changing factions', $currency, $standing->quantity)) {
            throw new \Exception('Failed to reset faction standing.');
        }
    }
    private const NAMES = ['user' => 'users', 'character' => 'mustangs', 'handler' => 'handlers'];
}
