<?php

namespace App\Helpers;

use Illuminate\Support\Arr;

class PageToggle {
    /*
    |--------------------------------------------------------------------------
    | Page Toggle
    |--------------------------------------------------------------------------
    |
    | The "Separate pages" switch on the Encyclopedia and World Lore lists.
    | It's off to start with, so a list shows every entry on one page.
    |
    */

    /**
     * More entries than any list has, for showing them all on one page.
     */
    private const EVERYTHING = 100000;

    /**
     * Whether lists are split into pages. The last choice is remembered for the rest of the visit.
     *
     * @return bool
     */
    public static function isOn() {
        $choice = request()->query('paged');
        if ($choice === '0' || $choice === '1') {
            session(['paged_lists' => $choice === '1']);
        }

        return (bool) session('paged_lists', false);
    }

    /**
     * Gets a list's entries: one page of them if the switch is on, or all of them if it's off.
     *
     * @param \Illuminate\Contracts\Database\Query\Builder|\Illuminate\Support\Collection $list
     * @param int                                                                         $perPage how many go on a page when the switch is on
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public static function paginate($list, $perPage = 20) {
        // With everything on one page, an old link to page 3 still works
        $page = self::isOn() ? null : 1;
        $count = self::isOn() ? $perPage : self::EVERYTHING;

        // Both of these take the page last, but a collection also takes the total instead of the columns
        $entries = $list instanceof \Illuminate\Support\Collection
            ? $list->paginate($count, null, $page)
            : $list->paginate($count, ['*'], 'page', $page);

        return $entries->appends(Arr::except(request()->query(), ['page', 'paged']));
    }

    /**
     * Gets the link that turns the switch on or off. It keeps the search and sorting, and goes back to the first page.
     *
     * @return string
     */
    public static function url() {
        return request()->fullUrlWithQuery(['page' => null, 'paged' => self::isOn() ? 0 : 1]);
    }
}
