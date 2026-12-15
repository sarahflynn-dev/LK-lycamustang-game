<?php

namespace App\Models\Traits;

use App\Models\WorldExpansion\FactionRankMember;
use Carbon\Carbon;
use Settings;

/**
 * World Expansion: a home location and a faction, for users, mustangs and handlers.
 *
 * The model must define worldType(): 'user', 'character' (mustangs) or 'handler'.
 * That names the site settings (WE_user_*, WE_character_*, WE_handler_*), the
 * location/faction flags (is_user_home, is_character_home, is_handler_home...)
 * and the faction rank member_type.
 */
trait HasWorldHome {
    /**
     * The home location (null when none is set).
     */
    public function home() {
        return $this->belongsTo('App\Models\WorldExpansion\Location', 'home_id');
    }

    /**
     * The faction (null when none is set).
     */
    public function faction() {
        return $this->belongsTo('App\Models\WorldExpansion\Faction', 'faction_id');
    }

    /**
     * Setting: 0 off, 1 follows owner (user: owner sets it), 2 owner sets it (user: staff only), 3 staff only.
     */
    public function getHomeSettingAttribute() {
        return (int) Settings::get('WE_'.$this->worldType().'_locations');
    }

    public function getFactionSettingAttribute() {
        return (int) Settings::get('WE_'.$this->worldType().'_factions');
    }

    /**
     * Whether the owner (not staff) may change this home / faction themselves.
     */
    public function getOwnerSetsHomeAttribute() {
        return $this->worldType() == 'user' ? $this->homeSetting == 1 : $this->homeSetting == 2;
    }

    public function getOwnerSetsFactionAttribute() {
        return $this->worldType() == 'user' ? $this->factionSetting == 1 : $this->factionSetting == 2;
    }

    /**
     * Whether this record keeps its own home / faction (instead of following its owner, or having none).
     */
    public function getHasOwnHomeAttribute() {
        return $this->worldType() == 'user' ? $this->homeSetting > 0 : $this->homeSetting > 1;
    }

    public function getHasOwnFactionAttribute() {
        return $this->worldType() == 'user' ? $this->factionSetting > 0 : $this->factionSetting > 1;
    }

    /**
     * The home location in effect (an owner's home when the setting says to follow it).
     */
    public function getEffectiveHomeAttribute() {
        if ($this->worldType() != 'user' && $this->homeSetting == 1) {
            return $this->user?->homeSetting ? $this->user->home : null;
        }

        return $this->homeSetting ? $this->home : null;
    }

    public function getEffectiveFactionAttribute() {
        if ($this->worldType() != 'user' && $this->factionSetting == 1) {
            return $this->user?->factionSetting ? $this->user->faction : null;
        }

        return $this->factionSetting ? $this->faction : null;
    }

    /**
     * Linked display names, or null.
     */
    public function getLocationAttribute() {
        return $this->effectiveHome?->fullDisplayName;
    }

    public function getCurrentFactionAttribute() {
        return $this->effectiveFaction?->fullDisplayName;
    }

    /**
     * Whether the change cooldown (WE_change_timelimit) has passed.
     */
    public function getCanChangeLocationAttribute() {
        return $this->worldCooldownPassed($this->home_changed);
    }

    public function getCanChangeFactionAttribute() {
        return $this->worldCooldownPassed($this->faction_changed);
    }

    /**
     * The rank held in the current faction: a closed rank this record was given,
     * otherwise the open rank its standing reaches.
     */
    public function getFactionRankAttribute() {
        $faction = $this->effectiveFaction;
        if (!$faction || !$faction->ranks()->count()) {
            return null;
        }
        // Following the owner's faction means holding the owner's rank too.
        if ($this->worldType() != 'user' && $this->factionSetting == 1) {
            return $this->user?->factionRank;
        }
        $member = FactionRankMember::where('member_type', $this->worldType())->where('member_id', $this->id)->where('faction_id', $faction->id)->first();
        if ($member && $member->rank) {
            return $member->rank;
        }
        $open = $faction->ranks()->where('is_open', 1);
        if (!$open->count()) {
            return null;
        }

        return $faction->ranks()->where('is_open', 1)->where('breakpoint', '<=', $this->factionStanding)->orderBy('breakpoint', 'DESC')->first();
    }

    /**
     * Faction standing: the amount held of the WE_faction_currency (0 when none is set).
     */
    public function getFactionStandingAttribute() {
        $currencyId = (int) Settings::get('WE_faction_currency');
        if (!$currencyId || !method_exists($this, 'getCurrencies')) {
            return 0;
        }

        return (int) ($this->getCurrencies(true)->where('id', $currencyId)->first()?->quantity ?? 0);
    }

    private function worldCooldownPassed($changed) {
        if (!$changed) {
            return true;
        }
        $changed = Carbon::parse($changed);
        $now = Carbon::now();

        return match ((int) Settings::get('WE_change_timelimit')) {
            1       => $now->year != $changed->year,
            2       => $now->year != $changed->year || $now->quarter != $changed->quarter,
            3       => $now->format('Y-m') != $changed->format('Y-m'),
            4       => $now->format('o-W') != $changed->format('o-W'),
            5       => !$now->isSameDay($changed),
            default => true,
        };
    }
}
