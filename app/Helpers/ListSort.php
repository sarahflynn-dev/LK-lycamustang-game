<?php

namespace App\Helpers;

class ListSort {
    /**
     * Sorts a list by the order picked in its search bar, for lists that only need the orders below.
     * The menu itself is widgets/_list_sort.
     *
     * @param \Illuminate\Contracts\Database\Query\Builder $query
     * @param string                                       $default the order to use until one is picked
     *
     * @return \Illuminate\Contracts\Database\Query\Builder
     */
    public static function apply($query, $default) {
        return match (self::current($default)) {
            'default'       => $query->orderBy('sort', 'DESC')->orderBy('id'),
            'alpha'         => $query->orderBy('name')->orderBy('id'),
            'alpha-reverse' => $query->orderBy('name', 'DESC')->orderBy('id'),
            'newest'        => $query->orderBy('id', 'DESC'),
            'oldest'        => $query->orderBy('id'),
        };
    }

    /**
     * Gets the order that was picked, or the list's usual one if there wasn't a valid pick.
     *
     * @param string $default
     *
     * @return string
     */
    public static function current($default) {
        $sort = request()->query('sort');

        return is_string($sort) && isset(self::options($default)[$sort]) ? $sort : $default;
    }

    /**
     * Gets the menu's choices. Only lists that staff arrange by hand have a "Default Order".
     *
     * @param string $default
     *
     * @return array
     */
    public static function options($default) {
        return ($default == 'default' ? ['default' => 'Default Order'] : []) + [
            'alpha'         => 'Sort Alphabetically (A-Z)',
            'alpha-reverse' => 'Sort Alphabetically (Z-A)',
            'newest'        => 'Newest First',
            'oldest'        => 'Oldest First',
        ];
    }
}
