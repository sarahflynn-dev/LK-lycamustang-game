<?php

namespace App\Models\Traits;

use App\Models\Xp\Level;

/**
 * XP and levels, for mustangs and handlers. XP is only ever changed by XpManager.
 */
trait HasXp {
    /**
     * Gets the level reached, the next one if there is one, and how far along the way to it (0-100).
     *
     * @return array
     */
    public function getXpProgressAttribute() {
        $xp = (int) $this->xp;
        $level = Level::where('xp', '<=', $xp)->orderBy('xp', 'DESC')->first();
        $next = Level::where('xp', '>', $xp)->orderBy('xp')->first();
        $from = $level->xp ?? 0;

        return [
            'level'   => $level,
            'next'    => $next,
            'percent' => $next ? (int) floor(($xp - $from) / ($next->xp - $from) * 100) : 100,
        ];
    }
}
