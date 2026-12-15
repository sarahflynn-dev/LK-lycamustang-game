<?php

namespace App\Models\Traits;

use App\Models\Equipment;
use App\Models\User\UserItem;
use App\Services\EquipmentManager;

trait WearsEquipment {
    /**
     * Returns equipment to its owner's inventory when the wearer changes hands or is deleted.
     */
    public static function bootWearsEquipment() {
        static::updated(function ($wearer) {
            if ($wearer->wasChanged('user_id')) {
                (new EquipmentManager)->release($wearer);
            }
        });
        static::deleted(function ($wearer) {
            (new EquipmentManager)->release($wearer);
        });
    }

    /**
     * Get what the mustang or character is wearing, in order.
     */
    public function equipment() {
        return $this->hasMany(Equipment::class, 'wearer_id')->where('wearer_type', self::wearerType())->where('is_background', 0)->orderBy('sort')->orderBy('id');
    }

    /**
     * Get the background item shown behind the art, if one is applied.
     */
    public function background() {
        return $this->hasOne(Equipment::class, 'wearer_id')->where('wearer_type', self::wearerType())->where('is_background', 1);
    }

    /**
     * Gets the wearer's key in the equipment config.
     *
     * @return string
     */
    public static function wearerType() {
        return strtolower(class_basename(self::class));
    }

    /**
     * Checks whether this can wear equipment. Genos can't, as they aren't full mustangs yet.
     *
     * @return bool
     */
    public function getCanWearAttribute() {
        return !$this->is_geno;
    }

    /**
     * Gets the background shown behind the art: the applied item's, or else the default from Site Images.
     *
     * @return string|null
     */
    public function getBackgroundUrlAttribute() {
        if (!$this->canWear) {
            return null;
        }
        if ($url = $this->background?->stack?->item?->backgroundUrl(self::wearerType())) {
            return $url;
        }
        $default = 'images/default-background-'.self::wearerType().'.png';

        return file_exists(public_path($default)) ? asset($default).'?v='.filemtime(public_path($default)) : null;
    }

    /**
     * Gets the HTML attributes that put the background behind an img tag. It shows wherever the picture is transparent.
     *
     * @return string|null
     */
    public function getBackdropAttribute() {
        $url = $this->backgroundUrl;

        return $url ? 'data-backdrop style="background-image: url(\''.e($url).'\')"' : null;
    }

    /**
     * Gets the items the owner has spare that fit, with how many there are of each.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getSpareEquipment() {
        return $this->getSpares(array_keys(config('lorekeeper.equipment.types')), fn ($item) => $item->sizes);
    }

    /**
     * Gets the backgrounds the owner has spare that fit, with how many there are of each.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getSpareBackgrounds() {
        return $this->getSpares(array_keys(config('lorekeeper.equipment.backgrounds')), fn ($item) => $item->backgroundFits);
    }

    /**
     * Gets the owner's spare items with any of the tags that fit, with how many there are of each.
     *
     * @param array    $tags
     * @param \Closure $fits gets who an item fits
     *
     * @return \Illuminate\Support\Collection
     */
    private function getSpares($tags, $fits) {
        return UserItem::where('user_id', $this->user_id)->where('count', '>', 0)
            ->whereHas('item.tags', fn ($query) => $query->active()->whereIn('tag', $tags))
            ->with('item')->get()
            ->filter(fn ($stack) => $stack->availableQuantity > 0 && in_array(self::wearerType(), $fits($stack->item)))
            ->groupBy('item_id')
            ->map(fn ($stacks) => $stacks->first()->item->name.' (x'.$stacks->sum('availableQuantity').')')
            ->sort();
    }
}
