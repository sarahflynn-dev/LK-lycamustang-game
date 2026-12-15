<?php

namespace App\Services;

use App\Models\SiteBanner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BannerService extends Service {
    /**
     * Updates one of the site banners.
     *
     * @param string                $key
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|SiteBanner
     */
    public function updateBanner($key, $data, $user) {
        DB::beginTransaction();

        $newImage = null;
        try {
            if (!isset(SiteBanner::KEYS[$key])) {
                throw new \Exception('That banner doesn\'t exist.');
            }
            $banner = SiteBanner::forKey($key);
            $oldImage = $banner->image;

            if (isset($data['image'])) {
                // A new name each time, so browsers don't keep showing the old image
                $newImage = $key.'-'.randomString(10).'.'.$data['image']->extension();
                $data['image']->move(public_path('images/banners'), $newImage);
                $banner->image = $newImage;
            } elseif (!empty($data['remove_image'])) {
                $banner->image = null;
            }
            $banner->position = $data['position'];
            $banner->save();

            if (!$this->logAdminAction($user, 'Updated Banner', 'Updated the '.SiteBanner::KEYS[$key][0].' banner')) {
                throw new \Exception('Failed to log admin action.');
            }

            $this->commitReturn($banner);

            if ($oldImage && $oldImage != $banner->image) {
                File::delete(public_path('images/banners/'.$oldImage));
            }

            return $banner;
        } catch (\Exception $e) {
            if ($newImage) {
                File::delete(public_path('images/banners/'.$newImage));
            }
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
