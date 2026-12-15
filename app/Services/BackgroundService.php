<?php

namespace App\Services;

use App\Models\SiteBackground;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackgroundService extends Service {
    /**
     * Updates the site background.
     *
     * @param array $data
     *
     * @return bool|SiteBackground
     */
    public function updateBackground($data) {
        DB::beginTransaction();

        $newImage = null;
        try {
            $background = SiteBackground::current();
            $oldImage = $background->image;

            if (isset($data['image'])) {
                // A new name each time, so browsers don't keep showing the old image.
                $newImage = 'background-'.randomString(10).'.'.$data['image']->extension();
                $data['image']->move(public_path('images'), $newImage);
                $background->image = $newImage;
            } elseif (isset($data['remove_image']) && $data['remove_image']) {
                $background->image = null;
            }

            $background->fill([
                'behavior' => $data['behavior'],
                'is_fixed' => isset($data['is_fixed']) && $data['is_fixed'],
                'fill'     => $data['fill'],
                'color_1'  => strtolower($data['color_1']),
                'color_2'  => strtolower($data['color_2']),
                'angle'    => $data['angle'],
            ])->save();

            $this->commitReturn($background);

            if ($oldImage && $oldImage != $background->image) {
                File::delete(public_path('images/'.$oldImage));
            }

            return $background;
        } catch (\Exception $e) {
            if ($newImage) {
                File::delete(public_path('images/'.$newImage));
            }
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
