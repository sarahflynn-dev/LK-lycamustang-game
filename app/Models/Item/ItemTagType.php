<?php

namespace App\Models\Item;

use App\Models\Model;
use Illuminate\Database\QueryException;

class ItemTagType extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tag', 'name', 'text_color', 'background_color', 'icon', 'show_on_items',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'item_tag_types';

    /**
     * Every kind of tag, once worked out for this request.
     *
     * @var array|null
     */
    private static $types = null;

    /**
     * Gets every kind of item tag, keyed by tag: the defaults from the config file, with any
     * changes staff have made on the Item Tags page.
     *
     * @return array
     */
    public static function types() {
        if (self::$types === null) {
            try {
                $saved = self::all()->keyBy('tag');
            } catch (QueryException $e) {
                // The table hasn't been added yet, so item names still show with the defaults
                $saved = collect();
            }

            self::$types = [];
            foreach (config('lorekeeper.item_tags') as $tag => $defaults) {
                self::$types[$tag] = ($saved->has($tag) ? $saved[$tag]->only(['name', 'text_color', 'background_color', 'icon', 'show_on_items']) : [])
                    + $defaults + ['icon' => null, 'show_on_items' => true];
            }
        }

        return self::$types;
    }

    /**
     * Forgets the worked out tags, after a change.
     */
    public static function refreshTypes() {
        self::$types = null;
    }

    /**
     * Gets the HTML for a tag's icon.
     *
     * @param string $tag
     *
     * @return string
     */
    public static function iconHtml($tag) {
        $icon = self::types()[$tag]['icon'] ?? null;

        return $icon ? '<i class="'.e($icon).' item-icon"></i>' : '';
    }

    /**
     * Gets the HTML for a tag's badge.
     *
     * @param string $tag
     *
     * @return string|null
     */
    public static function badge($tag) {
        $type = self::types()[$tag] ?? null;
        if (!$type) {
            return null;
        }

        return '<span class="badge" style="color: '.e($type['text_color']).';background-color: '.e($type['background_color']).';">'.self::iconHtml($tag).e($type['name']).'</span>';
    }
}
