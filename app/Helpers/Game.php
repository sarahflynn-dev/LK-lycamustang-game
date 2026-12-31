<?php

namespace App\Helpers;

use App\Facades\Settings;

/**
 * The numbers that pace the game: see config/lorekeeper/game.php.
 */
class Game {
    /**
     * Gets a game setting: what staff chose, or what it starts as.
     *
     * @param string $key
     *
     * @return int
     */
    public static function setting($key) {
        $field = self::fields()[$key];
        $value = Settings::get($key);

        return is_numeric($value) ? min($field['max'], max($field['min'], (int) $value)) : $field['default'];
    }

    /**
     * Every setting's field, by key.
     *
     * @return array
     */
    public static function fields() {
        return array_merge(...array_values(config('lorekeeper.game.settings')));
    }
}
