<?php

namespace App\Services;

use App\Models\CharacterCreator\CharacterCreator;
use App\Models\CharacterCreator\CreatorResult;
use App\Models\User\User;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CharacterCreatorManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Manager (Character Creator extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Renders members' finished pictures and charges for them. The live preview
    | is drawn in the browser the same way (see character_creator/_builder_js).
    |
    */

    /**
     * Makes a finished picture from the member's choices, charges the cost and keeps it.
     *
     * @param CharacterCreator $creator
     * @param array            $choices group id => [option, colors[layer id], marking, marking_color]
     * @param User             $user
     *
     * @return bool|CreatorResult
     */
    public function createResult($creator, $choices, $user) {
        DB::beginTransaction();
        $file = null;

        try {
            if (!$creator->allow_character_creation) {
                throw new \Exception('This creator is just for playing. Its pictures can\'t be saved.');
            }
            // Render before charging, so a broken creator never costs anything
            $png = $this->render($creator, $choices);

            User::where('id', $user->id)->lockForUpdate()->first();
            $this->charge($creator, $user);

            $result = CreatorResult::create([
                'user_id'              => $user->id,
                'character_creator_id' => $creator->id,
                'hash'                 => randomString(15),
                'created_at'           => Carbon::now(),
            ]);
            $file = $result->imageFilePath;
            if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0755, true)) {
                throw new \Exception('Failed to save the picture.');
            }
            if (file_put_contents($file, $png) === false) {
                throw new \Exception('Failed to save the picture.');
            }

            // Only the newest pictures are kept
            $old = CreatorResult::where('user_id', $user->id)->orderBy('id', 'DESC')->skip(CreatorResult::KEEP)->take(1000)->get();
            foreach ($old as $oldResult) {
                $path = $oldResult->imageFilePath;
                DB::afterCommit(fn () => file_exists($path) && unlink($path));
                $oldResult->delete();
            }

            return $this->commitReturn($result);
        } catch (\Exception $e) {
            if ($file && file_exists($file)) {
                unlink($file);
            }
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Draws the picture as PNG data.
     *
     * @param CharacterCreator $creator
     * @param array            $choices
     *
     * @return string
     */
    public function render($creator, $choices) {
        $plan = $this->plan($creator, $choices);
        if (!count($plan)) {
            throw new \Exception('Choose at least one part first.');
        }

        $canvas = null;
        foreach ($plan as [$path, $color]) {
            $image = $this->load($path);
            if (!$canvas) {
                $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagealphablending($canvas, false);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
                imagesavealpha($canvas, true);
                imagealphablending($canvas, true);
            }
            if ($color) {
                // White layers take the colour; shading darkens it the same way (matches the preview)
                imagefilter($image, IMG_FILTER_COLORIZE, hexdec(substr($color, 1, 2)) - 255, hexdec(substr($color, 3, 2)) - 255, hexdec(substr($color, 5, 2)) - 255);
            }
            imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagedestroy($image);
        }

        ob_start();
        imagepng($canvas);
        imagedestroy($canvas);

        return ob_get_clean();
    }

    /**
     * Works out which layer files to draw, bottom first, and their colours.
     * Only layers of this creator count, whatever was sent.
     *
     * @param CharacterCreator $creator
     * @param array            $choices
     *
     * @return array of [file path, colour or null]
     */
    public function plan($creator, $choices) {
        $plan = [];
        foreach ($creator->layerGroups()->with('layerOptions.layers')->get() as $group) {
            $choice = is_array($choices[$group->id] ?? null) ? $choices[$group->id] : [];
            $option = $group->layerOptions->firstWhere('id', (int) ($choice['option'] ?? 0));
            if (!$option && $group->is_mandatory) {
                $option = $group->layerOptions->first();
            }
            if (!$option) {
                continue;
            }

            $layers = $option->layers->filter(fn ($layer) => $layer->image_hash && file_exists($layer->imageFilePath));
            foreach ($layers->where('type', 'color') as $layer) {
                $plan[] = [$layer->imageFilePath, $this->color($choice['colors'][$layer->id] ?? null)];
            }
            if ($detail = $layers->where('type', 'detail')->firstWhere('id', (int) ($choice['marking'] ?? 0))) {
                $plan[] = [$detail->imageFilePath, $this->color($choice['marking_color'] ?? null)];
            }
            if ($lines = $layers->firstWhere('type', 'lines')) {
                $plan[] = [$lines->imageFilePath, null];
            }
        }

        return $plan;
    }

    /**
     * Takes the cost: currency, or items from any of the member's free stacks.
     *
     * @param CharacterCreator $creator
     * @param User             $user
     */
    private function charge($creator, $user) {
        if (!$creator->cost) {
            return;
        }
        $data = 'Used to make a picture with '.$creator->displayName;

        if ($creator->currency_id) {
            if (!$creator->currency || !(new CurrencyManager)->debitCurrency($user, null, 'Character Creator', $data, $creator->currency, $creator->cost)) {
                throw new \Exception('You need '.$creator->costDisplay.' to save a picture.');
            }

            return;
        }

        if ($creator->item_id) {
            $stacks = UserItem::with('item')->where('user_id', $user->id)->where('item_id', $creator->item_id)->where('count', '>', 0)->lockForUpdate()->get();
            $needed = $creator->cost;
            if ($stacks->sum(fn ($stack) => max(0, $stack->availableQuantity)) < $needed) {
                throw new \Exception('You need '.$creator->cost.' '.($creator->item->name ?? 'items').' (not held in trades or worn) to save a picture.');
            }
            foreach ($stacks as $stack) {
                $take = min(max(0, $stack->availableQuantity), $needed);
                if ($take && !(new InventoryManager)->debitStack($user, 'Character Creator', ['data' => $data], $stack, $take)) {
                    throw new \Exception('Failed to take the items.');
                }
                $needed -= $take;
                if (!$needed) {
                    break;
                }
            }
        }
    }

    /**
     * Loads a layer image as a true-colour image that keeps its transparency.
     *
     * @param string $path
     *
     * @return \GdImage
     */
    private function load($path) {
        $image = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'gif'   => imagecreatefromgif($path),
            default => imagecreatefrompng($path),
        };
        if (!$image) {
            throw new \Exception('A layer image couldn\'t be read. Please tell staff.');
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * A safe #rrggbb colour, white if none or invalid.
     *
     * @param mixed $color
     *
     * @return string
     */
    private function color($color) {
        return is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : '#ffffff';
    }
}
