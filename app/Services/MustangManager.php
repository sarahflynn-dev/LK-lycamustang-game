<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Facades\Settings;
use App\Helpers\Genetics;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangBookmark;
use App\Models\Mustang\MustangCategory;
use App\Models\Mustang\MustangCurrency;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangFeature;
use App\Models\Mustang\MustangImage;
use App\Models\Mustang\MustangTransfer;
use App\Models\Sales\SalesMustang;
use App\Models\Species\Subtype;
use App\Models\User\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Facades\Image;

class MustangManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Mustang Manager
    |--------------------------------------------------------------------------
    |
    | Handles creation and modification of mustang data.
    |
    */

    /**
     * Retrieves the next number to be used for a mustang's masterlist code.
     *
     * @param int $categoryId
     *
     * @return string
     */
    public function pullNumber($categoryId) {
        $digits = config('lorekeeper.settings.mustang_number_digits');
        $result = str_pad('', $digits, '0'); // A default value, in case
        $number = 0;

        // Give the lowest number not in use, overall or within the category, so numbers
        // freed up by deleted mustangs are used again before new ones
        $query = null;
        // Numbered Genos (bred ones) count too, so their numbers aren't given out again
        if (config('lorekeeper.settings.mustang_pull_number') == 'all') {
            $query = Mustang::whereNotNull('number');
        } elseif (config('lorekeeper.settings.mustang_pull_number') == 'category' && $categoryId) {
            $query = Mustang::whereNotNull('number')->where('mustang_category_id', $categoryId);
        }
        if ($query) {
            $used = $query->pluck('number')->map(fn ($n) => (int) ltrim($n, '0'))->flip();
            $number = 1;
            while ($used->has($number)) {
                $number++;
            }
            $number--;
        }

        $result = format_masterlist_number($number + 1, $digits);

        return $result;
    }

    /**
     * Creates a new mustang or Geno.
     *
     * @param array $data
     * @param User  $user
     * @param bool  $isGeno
     *
     * @return bool|Mustang
     */
    public function createMustang($data, $user, $isGeno = false) {
        DB::beginTransaction();

        try {
            if (!$isGeno && Mustang::where('slug', $data['slug'])->exists()) {
                throw new \Exception('Please enter a unique mustang code.');
            }

            if (!(isset($data['user_id']) && $data['user_id']) && !(isset($data['owner_url']) && $data['owner_url'])) {
                throw new \Exception('Please select an owner.');
            }
            if (!$isGeno) {
                if (!(isset($data['species_id']) && $data['species_id'])) {
                    throw new \Exception('Mustangs require a species.');
                }
            }
            // Rarity is optional; "No Rarity" (0) is saved as none
            $data['rarity_id'] = !empty($data['rarity_id']) ? $data['rarity_id'] : null;
            if (isset($data['subtype_id']) && $data['subtype_id']) {
                $subtype = Subtype::find($data['subtype_id']);
                if (!(isset($data['species_id']) && $data['species_id'])) {
                    throw new \Exception('Species must be selected to select a subtype.');
                }
                if (!$subtype || $subtype->species_id != $data['species_id']) {
                    throw new \Exception('Selected subtype invalid or does not match species.');
                }
            } else {
                $data['subtype_id'] = null;
            }

            // Get owner info
            $url = null;
            $recipientId = null;
            if (isset($data['user_id']) && $data['user_id']) {
                $recipient = User::find($data['user_id']);
            } elseif (isset($data['owner_url']) && $data['owner_url']) {
                $recipient = checkAlias($data['owner_url']);
            }

            if (is_object($recipient)) {
                $recipientId = $recipient->id;
                $data['user_id'] = $recipient->id;
            } else {
                $url = $recipient;
            }

            // Create mustang
            $mustang = $this->handleMustang($data, $isGeno);
            if (!$mustang) {
                throw new \Exception('Error happened while trying to create mustang.');
            }

            // Create mustang image
            $data['is_valid'] = true; // New image of new mustangs are always valid
            $image = $this->handleMustangImage($data, $mustang, $isGeno);
            if (!$image) {
                throw new \Exception('Error happened while trying to create image.');
            }

            // Update the mustang's image ID
            $mustang->mustang_image_id = $image->id;
            $mustang->save();

            // Create the mustang's lineage, if any ancestors were entered
            if (array_filter($data['lineage'] ?? [], fn ($ancestor) => array_filter($ancestor))) {
                $lineageManager = new LineageManager;
                if (!$lineageManager->updateLineage($data, $mustang->load('image'), $user)) {
                    throw new \Exception($lineageManager->errors()->first('error'));
                }
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, $recipientId, $url, $mustang->id, $isGeno ? 'Geno Created' : 'Mustang Created', 'Initial upload', 'mustang');

            // Add a log for the user
            // This logs ownership of the mustang
            $this->createLog($user->id, null, $recipientId, $url, $mustang->id, $isGeno ? 'Geno Created' : 'Mustang Created', 'Initial upload', 'user');

            // Update the user's FTO status and mustang count
            if (is_object($recipient)) {
                if (!$isGeno) {
                    $recipient->settings->is_fto = 0; // Genos don't affect the FTO status - YMMV
                }
                $recipient->settings->save();
            }

            // If the recipient has an account, send them a notification
            if (is_object($recipient) && $user->id != $recipient->id) {
                Notifications::create($isGeno ? 'GENO_GRANT' : 'MUSTANG_UPLOAD', $recipient, [
                    'mustang_url' => $mustang->url,
                ] + (
                    $isGeno ?
                    ['name' => $mustang->name] :
                    ['mustang_slug' => $mustang->slug]
                ));
            }

            if (!$this->logAdminAction($user, 'Created Mustang', 'Created '.$mustang->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($mustang);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Trims and optionally resizes and watermarks an image.
     *
     * @param MustangImage $mustangImage
     */
    public function processImage($mustangImage) {
        $imageProperties = getimagesize($mustangImage->imagePath.'/'.$mustangImage->imageFileName);
        if (($imageProperties[0] > 2000 || $imageProperties[1] > 2000) && extension_loaded('imagick')) {
            // For large images (in terms of dimensions),
            // use imagick instead, as it's better at handling them
            Config::set('image.driver', 'imagick');
        }

        $image = Image::make($mustangImage->imagePath.'/'.$mustangImage->imageFileName);
        // Trim transparent parts of image.
        if (config('lorekeeper.settings.masterlist_image_trim') == 1) {
            $image->trim('transparent');
        }

        if (config('lorekeeper.settings.masterlist_image_automation') == 1) {
            // Make the image be square
            $imageWidth = $image->width();
            $imageHeight = $image->height();

            if ($imageWidth > $imageHeight) {
                // Landscape
                $canvas = Image::canvas($image->width(), $image->width());
                $image = $canvas->insert($image, 'center');
            } else {
                // Portrait
                $canvas = Image::canvas($image->height(), $image->height());
                $image = $canvas->insert($image, 'center');
            }
        }

        // Add background fill if destination format is not transparent
        if (!in_array(config('lorekeeper.settings.masterlist_image_format'), ['png', 'webp']) && config('lorekeeper.settings.masterlist_image_format') != null && config('lorekeeper.settings.masterlist_image_background') != null) {
            $canvas = Image::canvas($image->width(), $image->height(), config('lorekeeper.settings.masterlist_image_background'));
            $image = $canvas->insert($image, 'center');
        }

        if (config('lorekeeper.settings.store_masterlist_fullsizes') == 1) {
            // Generate fullsize hash if not already generated,
            // then save the full-sized image
            if (!$mustangImage->fullsize_hash) {
                $mustangImage->fullsize_hash = randomString(15);
                $mustangImage->save();
            }

            if (config('lorekeeper.settings.masterlist_fullsizes_cap') != 0) {
                if ($image->width() > $image->height()) {
                    // Landscape
                    $image->resize(config('lorekeeper.settings.masterlist_fullsizes_cap'), null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                } else {
                    // Portrait
                    $image->resize(null, config('lorekeeper.settings.masterlist_fullsizes_cap'), function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
            }

            // Save the processed image
            $image->save($mustangImage->imagePath.'/'.$mustangImage->fullsizeFileName, 100, config('lorekeeper.settings.masterlist_fullsizes_format') != null ? config('lorekeeper.settings.masterlist_fullsizes_format') : $mustangImage->fullsize_extension);
        } else {
            // Delete fullsize if it was previously created.
            if (isset($mustangImage->fullsize_hash) ? file_exists(public_path($mustangImage->imageDirectory.'/'.$mustangImage->fullsizeFileName)) : false) {
                unlink($mustangImage->imagePath.'/'.$mustangImage->fullsizeFileName);
            }
        }

        // Resize image if desired
        if (config('lorekeeper.settings.masterlist_image_dimension') != 0) {
            if ($image->width() > $image->height()) {
                // Landscape
                if (config('lorekeeper.settings.masterlist_image_dimension_target') == 'shorter') {
                    $image->resize(null, config('lorekeeper.settings.masterlist_image_dimension'), function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                } else {
                    $image->resize(config('lorekeeper.settings.masterlist_image_dimension'), null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
            } else {
                // Portrait
                if (config('lorekeeper.settings.masterlist_image_dimension_target') == 'shorter') {
                    $image->resize(config('lorekeeper.settings.masterlist_image_dimension'), null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                } else {
                    $image->resize(null, config('lorekeeper.settings.masterlist_image_dimension'), function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
            }
        }
        // Watermark the image if desired
        if (config('lorekeeper.settings.watermark_masterlist_images') == 1) {
            $watermark = Image::make('images/watermark.png');

            if (config('lorekeeper.settings.watermark_resizing') == 1) {
                $imageWidth = $image->width();
                $imageHeight = $image->height();

                $wmWidth = $watermark->width();
                $wmHeight = $watermark->height();

                $wmScale = config('lorekeeper.settings.watermark_percent');

                // Assume Landscape by Default
                $maxSize = $imageWidth * $wmScale;

                if ($imageWidth > $imageHeight) {
                    // Landscape
                    $maxSize = $imageWidth * $wmScale;
                } else {
                    // Portrait
                    $maxSize = $imageHeight * $wmScale;
                }

                if ($wmWidth > $wmHeight) {
                    // Landscape
                    $watermark->resize($maxSize, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                } else {
                    // Portrait
                    $watermark->resize(null, $maxSize, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                }
            }
            $image->insert($watermark, 'center');
        }

        // Save the processed image
        $image->save($mustangImage->imagePath.'/'.$mustangImage->imageFileName, 100, config('lorekeeper.settings.masterlist_image_format'));
    }

    /**
     * Makes the thumbnail for an image: the whole picture, scaled down to fit the thumbnail size, never cropped.
     * Lists show it inside a 3:2 frame, so tall and wide art both fit.
     *
     * @param MustangDesignUpdate|MustangImage $mustangImage
     */
    public function makeThumbnail($mustangImage) {
        $path = $mustangImage->imagePath.'/'.$mustangImage->imageFileName;
        [$width, $height] = getimagesize($path);
        if (($width > 2000 || $height > 2000) && extension_loaded('imagick')) {
            Config::set('image.driver', 'imagick');
        }
        // Twice the size it's shown at, so it stays sharp on high-resolution screens
        $maxWidth = config('lorekeeper.settings.masterlist_thumbnails.width') * 2;
        $maxHeight = config('lorekeeper.settings.masterlist_thumbnails.height') * 2;

        Image::make($path)->resize($maxWidth, $maxHeight, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        })->save($mustangImage->thumbnailPath.'/'.$mustangImage->thumbnailFileName, 90);
    }

    /**
     * Creates a mustang log.
     *
     * @param int    $senderId
     * @param string $senderUrl
     * @param int    $recipientId
     * @param string $recipientUrl
     * @param int    $mustangId
     * @param string $type
     * @param string $data
     * @param string $logType
     * @param bool   $isUpdate
     * @param string $oldData
     * @param string $newData
     *
     * @return bool
     */
    public function createLog($senderId, $senderUrl, $recipientId, $recipientUrl, $mustangId, $type, $data, $logType, $isUpdate = false, $oldData = null, $newData = null) {
        return DB::table($logType == 'mustang' ? 'mustang_log' : 'user_mustang_log')->insert(
            [
                'sender_id'     => $senderId,
                'sender_url'    => $senderUrl,
                'recipient_id'  => $recipientId,
                'recipient_url' => $recipientUrl,
                'mustang_id'    => $mustangId,
                'log'           => $type.($data ? ' ('.$data.')' : ''),
                'log_type'      => $type,
                'data'          => $data,
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ] + ($logType == 'mustang' ?
                [
                    'change_log' => $isUpdate ? json_encode([
                        'old' => $oldData,
                        'new' => $newData,
                    ]) : null,
                ] : [])
        );
    }

    /**
     * Creates a mustang image.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool|Mustang
     */
    public function createImage($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if (!$mustang->is_geno) {
                if (!(isset($data['species_id']) && $data['species_id'])) {
                    throw new \Exception('Mustangs require a species.');
                }
            }
            // Rarity is optional; "No Rarity" (0) is saved as none
            $data['rarity_id'] = !empty($data['rarity_id']) ? $data['rarity_id'] : null;
            if (isset($data['subtype_id']) && $data['subtype_id']) {
                $subtype = Subtype::find($data['subtype_id']);
                if (!(isset($data['species_id']) && $data['species_id'])) {
                    throw new \Exception('Species must be selected to select a subtype.');
                }
                if (!$subtype || $subtype->species_id != $data['species_id']) {
                    throw new \Exception('Selected subtype invalid or does not match species.');
                }
            } else {
                $data['subtype_id'] = null;
            }

            $data['is_visible'] = 1;

            // Create mustang image
            $image = $this->handleMustangImage($data, $mustang);
            if (!$image) {
                throw new \Exception('Error happened while trying to create image.');
            }

            // Update the mustang's image ID
            $mustang->mustang_image_id = $image->id;
            $mustang->save();

            if (!$this->logAdminAction($user, 'Created Image', 'Created mustang image <a href="'.$mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, $mustang->user_id, ($mustang->user_id ? null : $mustang->owner_url), $mustang->id, 'Mustang Image Uploaded', '[#'.$image->id.']', 'mustang');

            // If the recipient has an account, send them a notification
            if ($mustang->user && $user->id != $mustang->user_id && $mustang->is_visible) {
                Notifications::create('IMAGE_UPLOAD', $mustang->user, [
                    'mustang_url'    => $mustang->url,
                    'mustang_slug'   => $mustang->slug,
                    'mustang_name'   => $mustang->name,
                    'sender_url'     => $user->url,
                    'sender_name'    => $user->name,
                ]);
            }

            // Notify bookmarkers
            $mustang->notifyBookmarkers('BOOKMARK_IMAGE');

            return $this->commitReturn($mustang);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang image.
     *
     * @param array        $data
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function updateImageFeatures($data, $image, $user) {
        DB::beginTransaction();

        try {
            // Check that the subtype matches
            if (isset($data['subtype_id']) && $data['subtype_id']) {
                $subtype = Subtype::find($data['subtype_id']);
                if (!(isset($data['species_id']) && $data['species_id'])) {
                    throw new \Exception('Species must be selected to select a subtype.');
                }
                if (!$subtype || $subtype->species_id != $data['species_id']) {
                    throw new \Exception('Selected subtype invalid or does not match species.');
                }
            }

            // Check that species & rarity are selected
            if (!(isset($data['species_id']) && $data['species_id'])) {
                throw new \Exception('Mustangs require a species.');
            }

            // Rarity is optional; "No Rarity" (0) is saved as none
            $data['rarity_id'] = !empty($data['rarity_id']) ? $data['rarity_id'] : null;

            if (!$this->logAdminAction($user, 'Updated Image', 'Updated mustang image features on <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            // Log old features
            $old = [];
            $old['features'] = $this->generateFeatureList($image);
            $old['species'] = $image->species_id ? $image->species->displayName : null;
            $old['subtype'] = $image->subtype_id ? $image->subtype->displayName : null;
            $old['rarity'] = $image->rarity_id ? $image->rarity->displayNameNoIcon : null;
            $old['height'] = $image->mustang->height;
            $applied = $image->mustang->background()->with('stack.item')->first();
            $old['background'] = $applied?->stack?->item?->displayName;

            // Clear old features
            $image->features()->delete();

            // Attach features
            foreach ($data['feature_id'] as $key => $featureId) {
                if ($featureId) {
                    $feature = MustangFeature::create(['mustang_image_id' => $image->id, 'feature_id' => $featureId, 'data' => $data['feature_data'][$key]]);
                }
            }

            // Update other stats
            $image->species_id = $data['species_id'];
            $image->subtype_id = $data['subtype_id'] ?: null;
            $image->rarity_id = $data['rarity_id'];
            $image->save();

            $new = [];
            $new['features'] = $this->generateFeatureList($image);
            $new['species'] = $image->species_id ? $image->species->displayName : null;
            $new['subtype'] = $image->subtype_id ? $image->subtype->displayName : null;
            $new['rarity'] = $image->rarity_id ? $image->rarity->displayNameNoIcon : null;

            // Mustang also keeps track of these features
            $image->mustang->rarity_id = $image->rarity_id;
            // Height is set here for mustangs (Genos have none)
            if (!$image->mustang->is_geno && isset($data['height'])) {
                $image->mustang->height = $data['height'];
            }
            $image->mustang->save();
            $new['height'] = $image->mustang->height;

            // The background behind the art: the same one the owner applies from their inventory.
            // None takes it off and returns it to the inventory; otherwise one of the owner's spare backgrounds goes on.
            if (array_key_exists('background_item_id', $data) && $image->mustang->canWear) {
                $wanted = $data['background_item_id'] ?: null;
                if ($wanted != $applied?->stack?->item_id) {
                    $equipment = new EquipmentManager;
                    if (!$wanted) {
                        $done = $equipment->unequip($applied, $user);
                    } elseif (!$image->mustang->user) {
                        throw new \Exception('Backgrounds come from the owner\'s inventory, so this mustang\'s owner needs an account on the site.');
                    } else {
                        $done = $equipment->applyBackgroundItem($image->mustang, $wanted, $image->mustang->user);
                    }
                    if (!$done) {
                        throw new \Exception($equipment->errors()->first('error'));
                    }
                }
            }
            $new['background'] = $image->mustang->background()->with('stack.item')->first()?->stack?->item?->displayName;

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Traits Updated', '#'.$image->id, 'mustang', true, $old, $new);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates image data.
     *
     * @param array        $data
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function updateImageNotes($data, $image, $user) {
        DB::beginTransaction();

        try {
            $old = $image->parsed_description;

            // Update the image's notes
            $image->description = $data['description'];
            $image->parsed_description = parse($data['description']);
            $image->save();

            if (!$this->logAdminAction($user, 'Updated Image Notes', 'Updated image <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Notes Updated', '[#'.$image->id.']', 'mustang', true, $old, $image->parsed_description);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates image credits.
     *
     * @param array        $data
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function updateImageCredits($data, $image, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Image Credits', 'Updated mustang image credits on <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            $old = $this->generateCredits($image);

            // Clear old artists/designers
            $image->creators()->delete();

            // Check if entered url(s) have aliases associated with any on-site users
            $designers = array_filter($data['designer_url']); // filter null values
            foreach ($designers as $key=> $url) {
                $recipient = checkAlias($url, false);
                if (is_object($recipient)) {
                    $data['designer_id'][$key] = $recipient->id;
                    $designers[$key] = null;
                }
            }
            $artists = array_filter($data['artist_url']);  // filter null values
            foreach ($artists as $key=> $url) {
                $recipient = checkAlias($url, false);
                if (is_object($recipient)) {
                    $data['artist_id'][$key] = $recipient->id;
                    $artists[$key] = null;
                }
            }

            // Check that users with the specified id(s) exist on site
            foreach ($data['designer_id'] as $id) {
                if (isset($id) && $id) {
                    $user = User::find($id);
                    if (!$user) {
                        throw new \Exception('One or more designers is invalid.');
                    }
                }
            }
            foreach ($data['artist_id'] as $id) {
                if (isset($id) && $id) {
                    $user = $user = User::find($id);
                    if (!$user) {
                        throw new \Exception('One or more artists is invalid.');
                    }
                }
            }

            // Attach artists/designers, crediting each person or link once per role
            $credited = [];
            foreach ($data['designer_id'] as $key => $id) {
                if (($id || $data['designer_url'][$key]) && !in_array($creditKey = 'Designer|'.$id.'|'.$data['designer_url'][$key], $credited)) {
                    $credited[] = $creditKey;
                    DB::table('mustang_image_creators')->insert([
                        'mustang_image_id'   => $image->id,
                        'type'               => 'Designer',
                        'url'                => $data['designer_url'][$key],
                        'user_id'            => $id,
                    ]);
                }
            }
            foreach ($data['artist_id'] as $key => $id) {
                if (($id || $data['artist_url'][$key]) && !in_array($creditKey = 'Artist|'.$id.'|'.$data['artist_url'][$key], $credited)) {
                    $credited[] = $creditKey;
                    DB::table('mustang_image_creators')->insert([
                        'mustang_image_id'   => $image->id,
                        'type'               => 'Artist',
                        'url'                => $data['artist_url'][$key],
                        'user_id'            => $id,
                    ]);
                }
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Credits Updated', '[#'.$image->id.']', 'mustang', true, $old, $this->generateCredits($image));

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Reuploads an image.
     *
     * @param array        $data
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function reuploadImage($data, $image, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Reuploaded Image', 'Reuploaded mustang image <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            if (config('lorekeeper.settings.masterlist_image_format') != null) {
                // Remove old versions so that images in various filetypes don't pile up
                if (file_exists($image->imagePath.'/'.$image->imageFileName)) {
                    unlink($image->imagePath.'/'.$image->imageFileName);
                }
                if (isset($image->fullsize_hash) ? file_exists(public_path($image->imageDirectory.'/'.$image->fullsizeFileName)) : false) {
                    if (file_exists($image->imagePath.'/'.$image->fullsizeFileName)) {
                        unlink($image->imagePath.'/'.$image->fullsizeFileName);
                    }
                }
                if (file_exists($image->imagePath.'/'.$image->thumbnailFileName)) {
                    unlink($image->imagePath.'/'.$image->thumbnailFileName);
                }

                // Set the image's extension in the DB as defined in settings
                $image->extension = config('lorekeeper.settings.masterlist_image_format');
                $image->save();
            } else {
                // Get uploaded image's extension and save it to the DB
                $image->extension = $data['image']->getClientOriginalExtension();
                $image->save();
            }

            // Save image
            $this->handleImage($data['image'], $image->imageDirectory, $image->imageFileName);

            $isGeno = $image->mustang->is_geno ? true : false;
            // Process and save the image itself, then make the thumbnail from the whole of it
            if (!$isGeno) {
                $this->processImage($image);
            }
            $this->makeThumbnail($image);
            // Marks the image as changed, so its links change and browsers show the new file
            $image->touch();

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Reuploaded', '[#'.$image->id.']', 'mustang');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes an image.
     *
     * @param MustangImage $image
     * @param User         $user
     * @param bool         $forceDelete
     *
     * @return bool
     */
    public function deleteImage($image, $user, $forceDelete = false) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Deleted Image', 'Deleted mustang image <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            if (!$forceDelete && $image->mustang->mustang_image_id == $image->id) {
                throw new \Exception("Cannot delete a mustang's active image.");
            }

            $image->features()->delete();

            $image->delete();

            // If it was the registration art, the Registration tab goes. The title stays
            if ($image->mustang->registration_image_id == $image->id) {
                $image->mustang->update(['registration_image_id' => null]);
            }

            // Delete the image files
            if (file_exists($image->imagePath.'/'.$image->imageFileName)) {
                unlink($image->imagePath.'/'.$image->imageFileName);
            }
            if (isset($image->fullsize_hash) ? file_exists(public_path($image->imageDirectory.'/'.$image->fullsizeFileName)) : false) {
                if (file_exists($image->imagePath.'/'.$image->fullsizeFileName)) {
                    unlink($image->imagePath.'/'.$image->fullsizeFileName);
                }
            }
            if (file_exists($image->imagePath.'/'.$image->thumbnailFileName)) {
                unlink($image->imagePath.'/'.$image->thumbnailFileName);
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Deleted', '[#'.$image->id.']', 'mustang');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates image settings.
     *
     * @param array        $data
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function updateImageSettings($data, $image, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Image', 'Updated mustang image settings on <a href="'.$image->mustang->url.'">#'.$image->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            if ($image->mustang->mustang_image_id == $image->id && !isset($data['is_visible'])) {
                throw new \Exception("Cannot hide a mustang's active image.");
            }

            $image->is_valid = isset($data['is_valid']);
            $image->is_visible = isset($data['is_visible']);
            // Only registration artwork can go without the background
            if ($image->mustang->registration_image_id == $image->id) {
                $image->show_background = isset($data['show_background']);
            }
            $image->save();

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Visibility/Validity Updated', '[#'.$image->id.']', 'mustang');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang's active image.
     *
     * @param MustangImage $image
     * @param User         $user
     *
     * @return bool
     */
    public function updateActiveImage($image, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Image', 'Set image <a href="'.$image->mustang->url.'">#'.$image->id.'</a> to active image')) {
                throw new \Exception('Failed to log admin action.');
            }

            if ($image->mustang->mustang_image_id == $image->id) {
                return true;
            }
            if (!$image->is_visible) {
                throw new \Exception("Cannot set a non-visible image as the mustang's active image.");
            }

            $image->mustang->mustang_image_id = $image->id;
            $image->mustang->save();

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Active Image Updated', '[#'.$image->id.']', 'mustang');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts a mustang's images.
     *
     * @param array $data
     * @param User  $user
     * @param mixed $mustang
     *
     * @return bool
     */
    public function sortImages($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            $ids = explode(',', $data['sort']);
            $images = MustangImage::whereIn('id', $ids)->where('mustang_id', $mustang->id)->get();

            if (count($images) != count($ids)) {
                throw new \Exception('Invalid image included in sorting order.');
            }
            if (!$images->first()->is_visible) {
                throw new \Exception("Cannot set a non-visible image as the mustang's active image.");
            }

            $order = array_flip($ids);
            foreach ($images as $image) {
                $image->sort = $order[$image->id];
                $image->save();
            }

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $image->mustang_id, 'Image Order Updated', '', 'mustang');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sets the mustang a user features on their profile, or clears it (Selected Character extension).
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool
     */
    public function selectMustang($data, $user) {
        DB::beginTransaction();

        try {
            $id = $data['mustang_id'] ?? null;
            if ($id) {
                // Only one of the user's own mustangs that everyone can see, and not a geno
                $mustang = Mustang::geno(0)->visible()->where('user_id', $user->id)->find($id);
                if (!$mustang) {
                    throw new \Exception('Choose one of your mustangs.');
                }
            }
            $user->settings->update(['selected_mustang_id' => $id ?: null]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts a user's mustangs.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool
     */
    public function sortMustangs($data, $user) {
        DB::beginTransaction();

        try {
            $ids = array_reverse(explode(',', $data['sort']));
            $mustangs = Mustang::geno(0)->whereIn('id', $ids)->where('user_id', $user->id)->where('is_visible', 1)->get();

            if (count($mustangs) != count($ids)) {
                throw new \Exception('Invalid mustang included in sorting order.');
            }

            $order = array_flip($ids);
            foreach ($mustangs as $mustang) {
                $mustang->sort = $order[$mustang->id];
                $mustang->save();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang's stats.
     *
     * @param array $data
     * @param User  $user
     * @param mixed $mustang
     *
     * @return bool
     */
    public function updateMustangStats($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Stats', 'Updated mustang stats on '.$mustang->displayname)) {
                throw new \Exception('Failed to log admin action.');
            }

            if (!$mustang->is_geno && Mustang::where('slug', $data['slug'])->where('id', '!=', $mustang->id)->exists()) {
                throw new \Exception('Mustang code must be unique.');
            }

            $mustangData = Arr::only(Genetics::fill($data), [
                'mustang_category_id',
                'number', 'slug',
                'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            ]);
            $mustangData['is_sellable'] = isset($data['is_sellable']);
            $mustangData['is_tradeable'] = isset($data['is_tradeable']);
            $mustangData['is_giftable'] = isset($data['is_giftable']);
            $mustangData['sale_value'] = $data['sale_value'] ?? 0;
            $mustangData['transferrable_at'] = $data['transferrable_at'] ?? null;
            if ($mustang->is_geno) {
                $mustangData['name'] = (isset($data['name']) && $data['name']) ? $data['name'] : null;
            } else {
                $mustangData += Arr::only($data, ['name', 'registered_name', 'height']);
            }

            // Needs to be cleaned up
            $result = [];
            $old = [];
            $new = [];
            if (!$mustang->is_geno) {
                if ($mustangData['mustang_category_id'] != $mustang->mustang_category_id) {
                    $result[] = 'mustang category';
                    $old['mustang_category'] = $mustang->category->displayName;
                    $new['mustang_category'] = MustangCategory::find($mustangData['mustang_category_id'])->displayName;
                }
                if ($mustangData['number'] != $mustang->number) {
                    $result[] = 'mustang number';
                    $old['number'] = $mustang->number;
                    $new['number'] = $mustangData['number'];
                }
                if ($mustangData['slug'] != $mustang->slug) {
                    $result[] = 'mustang code';
                    $old['slug'] = $mustang->slug;
                    $new['slug'] = $mustangData['slug'];
                }
            } else {
                if ($mustangData['name'] != $mustang->name) {
                    $result[] = 'name';
                    $old['name'] = $mustang->name;
                    $new['name'] = $mustangData['name'];
                }
            }
            $details = $mustang->is_geno ? [] : ['name', 'registered_name', 'height'];
            foreach (array_merge($details, ['breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly']) as $detail) {
                if (array_key_exists($detail, $mustangData) && $mustangData[$detail] != $mustang->$detail) {
                    $result[] = $detail == 'registered_name' ? 'registered title' : $detail;
                    $old[$detail] = $mustang->$detail;
                    $new[$detail] = $mustangData[$detail];
                }
            }
            if ($mustangData['is_sellable'] != $mustang->is_sellable) {
                $result[] = 'sellable status';
                $old['is_sellable'] = $mustang->is_sellable;
                $new['is_sellable'] = $mustangData['is_sellable'];
            }
            if ($mustangData['is_tradeable'] != $mustang->is_tradeable) {
                $result[] = 'tradeable status';
                $old['is_tradeable'] = $mustang->is_tradeable;
                $new['is_tradeable'] = $mustangData['is_tradeable'];
            }
            if ($mustangData['is_giftable'] != $mustang->is_giftable) {
                $result[] = 'giftable status';
                $old['is_giftable'] = $mustang->is_giftable;
                $new['is_giftable'] = $mustangData['is_giftable'];
            }
            if ($mustangData['sale_value'] != $mustang->sale_value) {
                $result[] = 'sale value';
                $old['sale_value'] = $mustang->sale_value;
                $new['sale_value'] = $mustangData['sale_value'];
            }
            if ($mustangData['transferrable_at'] != $mustang->transferrable_at) {
                $result[] = 'transfer cooldown';
                $old['transferrable_at'] = $mustang->transferrable_at;
                $new['transferrable_at'] = $mustangData['transferrable_at'];
            }

            if (count($result)) {
                $mustang->update($mustangData);

                // Add a log for the mustang
                // This logs all the updates made to the mustang
                $this->createLog($user->id, null, null, null, $mustang->id, 'Mustang Updated', ucfirst(implode(', ', $result)).' edited', 'mustang', true, $old, $new);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Edits everything about a mustang at once, from the admin Edit Mustang page, which is laid out like Create Mustang.
     * Each part is saved and logged as it is from the mustang's page; if any part fails, nothing is saved.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function editMustang($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            $fail = fn () => throw new \Exception($this->errors()->first() ?: 'The mustang couldn\'t be saved.');

            // Name, numbers, horse details and transfer settings
            $this->updateMustangStats($data, $mustang, $user) || $fail();
            $mustang->refresh();

            if (($data['description'] ?? null) != $mustang->description) {
                $this->updateMustangDescription(['description' => $data['description'] ?? null], $mustang, $user) || $fail();
            }
            if (isset($data['is_visible']) != (bool) $mustang->is_visible) {
                $this->updateMustangSettings($data, $mustang, $user) || $fail();
            }

            // Species, rarity, traits, height and background, on the active image
            if ($image = $mustang->image) {
                $traits = fn ($ids, $extras) => collect($ids)->map(fn ($id, $key) => $id ? $id.'|'.($extras[$key] ?? '') : null)->filter()->values()->all();
                $changed = ($data['species_id'] ?? null) != $image->species_id
                    || ($data['subtype_id'] ?? null ?: null) != $image->subtype_id
                    || ($data['rarity_id'] ?? null) != $image->rarity_id
                    || (!$mustang->is_geno && ($data['height'] ?? null) != $mustang->height)
                    || (array_key_exists('background_item_id', $data) && ($data['background_item_id'] ?: null) != $mustang->background()->with('stack')->first()?->stack?->item_id)
                    || $traits($data['feature_id'] ?? [], $data['feature_data'] ?? []) != $traits($image->features->pluck('feature_id')->all(), $image->features->pluck('data')->all());
                if ($changed) {
                    $this->updateImageFeatures($data + ['feature_id' => [], 'feature_data' => []], $image, $user) || $fail();
                }
            }

            // Lineage
            $lineageManager = new LineageManager;
            if (!$lineageManager->updateLineage(Arr::only($data, ['lineage', 'lineage_autofill', 'lineage_update_descendants']), $mustang->fresh(), $user)) {
                throw new \Exception($lineageManager->errors()->first('error'));
            }

            // A new owner, only if one was picked
            if (!empty($data['recipient_id']) || !empty($data['recipient_url'])) {
                $this->adminTransfer(Arr::only($data, ['recipient_id', 'recipient_url', 'cooldown', 'reason']), $mustang->fresh(), $user) || $fail();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang's description.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function updateMustangDescription($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Mustang Description', 'Updated mustang description on '.$mustang->displayname)) {
                throw new \Exception('Failed to log admin action.');
            }

            $old = $mustang->parsed_description;

            // Update the image's notes
            $mustang->description = $data['description'];
            $mustang->parsed_description = parse($data['description']);
            $mustang->save();

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $mustang->id, 'Mustang Description Updated', '', 'mustang', true, $old, $mustang->parsed_description);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang's settings.
     *
     * @param array $data
     * @param User  $user
     * @param mixed $mustang
     *
     * @return bool
     */
    public function updateMustangSettings($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if (!$this->logAdminAction($user, 'Updated Mustang Settings', 'Updated mustang settings on '.$mustang->displayname)) {
                throw new \Exception('Failed to log admin action.');
            }

            $old = ['is_visible' => $mustang->is_visible];

            $mustang->is_visible = isset($data['is_visible']);
            $mustang->save();

            // Add a log for the mustang
            // This logs all the updates made to the mustang
            $this->createLog($user->id, null, null, null, $mustang->id, 'Mustang Visibility Updated', '', 'mustang', true, $old, ['is_visible' => $mustang->is_visible]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Changes a mustang's number and code (its ID and page address). Staff only.
     *
     * @param Mustang $mustang
     * @param string  $number
     * @param string  $slug
     * @param User    $user
     *
     * @return bool
     */
    public function updateMustangCode($mustang, $number, $slug, $user) {
        DB::beginTransaction();

        try {
            if (!$user->hasPower('manage_mustangs')) {
                throw new \Exception('Only staff can change a mustang\'s number or code.');
            }
            if ($number == $mustang->number && $slug == $mustang->slug) {
                return $this->commitReturn(true);
            }
            if (Mustang::where('slug', $slug)->where('id', '!=', $mustang->id)->exists()) {
                throw new \Exception('Another mustang already has the code '.$slug.'.');
            }
            if (!$this->logAdminAction($user, 'Updated Mustang Code', 'Changed mustang '.$mustang->slug.' to <a href="'.url('mustang/'.$slug).'">'.$slug.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }
            $old = ['number' => $mustang->number, 'slug' => $mustang->slug];
            $mustang->number = $number;
            $mustang->slug = $slug;
            $mustang->save();
            $this->createLog($user->id, null, null, null, $mustang->id, 'Mustang Updated', 'Number and code changed', 'mustang', true, $old, ['number' => $number, 'slug' => $slug]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a mustang's profile.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     * @param bool    $isAdmin
     *
     * @return bool
     */
    public function updateMustangProfile($data, $mustang, $user, $isAdmin = false) {
        DB::beginTransaction();

        try {
            $notifyTrading = false;
            $notifyGiftArt = false;
            $notifyGiftWriting = false;

            // Allow updating the gift art/trading options if the editing
            // user owns the mustang
            if (!$isAdmin) {
                if ($mustang->user_id != $user->id) {
                    throw new \Exception('You cannot edit this mustang.');
                }

                if ($mustang->is_trading != isset($data['is_trading'])) {
                    $notifyTrading = true;
                }
                if (isset($data['is_gift_art_allowed']) && $mustang->is_gift_art_allowed != $data['is_gift_art_allowed']) {
                    $notifyGiftArt = true;
                }
                if (isset($data['is_gift_writing_allowed']) && $mustang->is_gift_writing_allowed != $data['is_gift_writing_allowed']) {
                    $notifyGiftWriting = true;
                }

                $mustang->is_gift_art_allowed = isset($data['is_gift_art_allowed']) && $data['is_gift_art_allowed'] <= 2 ? $data['is_gift_art_allowed'] : 0;
                $mustang->is_gift_writing_allowed = isset($data['is_gift_writing_allowed']) && $data['is_gift_writing_allowed'] <= 2 ? $data['is_gift_writing_allowed'] : 0;
                $mustang->is_trading = isset($data['is_trading']);
                $mustang->save();
            } else {
                if (!$this->logAdminAction($user, 'Updated Mustang Profile', 'Updated mustang profile on '.$mustang->displayname)) {
                    throw new \Exception('Failed to log admin action.');
                }
            }

            // Update the mustang's profile. The Registered Title is set through Registration
            if (!$mustang->is_geno) {
                $mustang->fill(Arr::only($data, ['name']));
                $mustang->profile->fill($this->customArtData($data, $mustang));
            }
            $mustang->save();

            if (!$mustang->is_geno && config('lorekeeper.extensions.mustang_TH_profile_link')) {
                $mustang->profile->link = $data['link'];
            }
            $mustang->profile->save();

            $mustang->profile->text = $data['text'];
            $mustang->profile->parsed_text = parse($data['text']);
            $mustang->profile->save();

            if ($isAdmin && isset($data['alert_user']) && $mustang->is_visible && $mustang->user_id) {
                Notifications::create('MUSTANG_PROFILE_EDIT', $mustang->user, [
                    'mustang_name'   => $mustang->name,
                    'mustang_slug'   => $mustang->is_geno ? $mustang->id : $mustang->slug,
                    'sender_url'     => $user->url,
                    'sender_name'    => $user->name,
                ]);
            }

            if ($notifyTrading) {
                $mustang->notifyBookmarkers('BOOKMARK_TRADING');
            }
            if ($notifyGiftArt) {
                $mustang->notifyBookmarkers('BOOKMARK_GIFTS');
            }
            if ($notifyGiftWriting) {
                $mustang->notifyBookmarkers('BOOKMARK_GIFT_WRITING');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a mustang.
     *
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function deleteMustang($mustang, $user) {
        DB::beginTransaction();

        try {
            // Entries left behind by sale posts that were deleted don't count, and are cleared
            SalesMustang::where('mustang_id', $mustang->id)->whereDoesntHave('sales')->delete();
            if ($listing = SalesMustang::where('mustang_id', $mustang->id)->with('sales')->first()) {
                throw new \Exception('This mustang is listed in the sale post "'.$listing->sales->title.'". Remove it from that post, or delete the post, before deleting the mustang.');
            }
            if ($mustang->user_id) {
                $mustang->user->settings->save();
            }

            if (!$this->logAdminAction($user, 'Deleted Mustang', 'Deleted mustang '.$mustang->slug)) {
                throw new \Exception('Failed to log admin action.');
            }

            // Delete associated bookmarks
            MustangBookmark::where('mustang_id', $mustang->id)->delete();

            // Delete associated features and images
            // Images use soft deletes
            foreach ($mustang->images as $image) {
                $image->features()->delete();
                $image->delete();
            }

            // Delete associated currencies
            MustangCurrency::where('mustang_id', $mustang->id)->delete();

            // Delete associated design updates, giving back any registration fee still waiting on staff
            // Design updates use soft deletes
            foreach (MustangDesignUpdate::where('mustang_id', $mustang->id)->where('status', 'Pending')->get() as $update) {
                (new DesignUpdateManager)->refundFee($update);
            }
            MustangDesignUpdate::where('mustang_id', $mustang->id)->delete();

            // Delete mustang
            // This is a soft delete, so the mustang still kind of exists
            $mustang->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Creates a mustang transfer.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function createTransfer($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if ($user->id != $mustang->user_id) {
                throw new \Exception('You do not own this mustang.');
            }
            if (!$mustang->is_sellable && !$mustang->is_tradeable && !$mustang->is_giftable) {
                throw new \Exception('This mustang is not transferrable.');
            }
            if ($mustang->transferrable_at && $mustang->transferrable_at->isFuture()) {
                throw new \Exception('This mustang is still on transfer cooldown and cannot be transferred.');
            }
            if (MustangTransfer::active()->where('mustang_id', $mustang->id)->exists()) {
                throw new \Exception('This mustang is in an active transfer.');
            }
            if ($mustang->trade_id) {
                throw new \Exception('This mustang is in an active trade.');
            }

            $recipient = User::find($data['recipient_id']);
            if (!$recipient) {
                throw new \Exception('Invalid user selected.');
            }
            if ($recipient->is_banned) {
                throw new \Exception('Cannot transfer mustang to a banned member.');
            }

            // deletes any pending design drafts
            foreach ($mustang->designUpdate as $update) {
                if ($update->status == 'Draft') {
                    if (!(new DesignUpdateManager)->rejectRequest('Cancelled by '.$user->displayName.' in order to transfer mustang to another user', $update, $user, true, false)) {
                        throw new \Exception('Could not cancel pending request.');
                    }
                }
            }

            $queueOpen = Settings::get('open_transfers_queue');

            MustangTransfer::create([
                'user_reason'  => $data['user_reason'],  // pulls from this mustangs user_reason collum
                'mustang_id'   => $mustang->id,
                'sender_id'    => $user->id,
                'recipient_id' => $recipient->id,
                'status'       => 'Pending',

                // if the queue is closed, all transfers are auto-approved
                'is_approved'  => !$queueOpen,
            ]);

            if (!$queueOpen) {
                Notifications::create('MUSTANG_TRANSFER_RECEIVED', $recipient, [
                    'mustang_url'    => $mustang->url,
                    'mustang_name'   => $mustang->slug,
                    'sender_name'    => $user->name,
                    'sender_url'     => $user->url,
                ]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Forces an admin transfer of a mustang.
     *
     * @param array   $data
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function adminTransfer($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            if (isset($data['recipient_id']) && $data['recipient_id']) {
                $recipient = User::find($data['recipient_id']);
                if (!$recipient) {
                    throw new \Exception('Invalid user selected.');
                }
                if ($mustang->user_id == $recipient->id) {
                    throw new \Exception('Cannot transfer a mustang to the same user.');
                }
                if (!$this->logAdminAction($user, 'Admin Transfer', 'Admin transferred '.$mustang->displayname.' to '.$recipient->displayName)) {
                    throw new \Exception('Failed to log admin action.');
                }
            } elseif (isset($data['recipient_url']) && $data['recipient_url']) {
                // Transferring to an off-site user
                $recipient = checkAlias($data['recipient_url']);
                if (!$this->logAdminAction($user, 'Admin Transfer', 'Admin transferred '.$mustang->displayname.' to '.$recipient)) {
                    throw new \Exception('Failed to log admin action.');
                }
            } else {
                throw new \Exception('Please enter a recipient for the transfer.');
            }

            // If the mustang is in an active transfer, cancel it
            $transfer = MustangTransfer::active()->where('mustang_id', $mustang->id)->first();
            if ($transfer) {
                $transfer->status = 'Canceled';
                $transfer->reason = 'Transfer canceled by '.$user->displayName.' in order to transfer mustang to another user';
                $transfer->save();
            }
            // deletes any pending design drafts
            foreach ($mustang->designUpdate as $update) {
                if ($update->status == 'Draft') {
                    if (!(new DesignUpdateManager)->rejectRequest('Cancelled by '.$user->displayName.' in order to transfer mustang to another user', $update, $user, true, false)) {
                        throw new \Exception('Could not cancel pending request.');
                    }
                }
            }

            $sender = $mustang->user;

            $this->moveMustang($mustang, $recipient, 'Transferred by '.$user->displayName.(isset($data['reason']) ? ': '.$data['reason'] : ''), $data['cooldown'] ?? -1);

            // Add notifications for the old and new owners
            if ($sender) {
                Notifications::create('MUSTANG_SENT', $sender, [
                    'mustang_name'   => $mustang->slug,
                    'mustang_url'    => $mustang->is_geno ? 'geno/'.$mustang->id : 'mustang/'.$mustang->slug,
                    'sender_name'    => $user->name,
                    'sender_url'     => $user->url,
                    'recipient_name' => is_object($recipient) ? $recipient->name : prettyProfileName($recipient),
                    'recipient_url'  => is_object($recipient) ? $recipient->url : $recipient,
                ]);
            }
            if (is_object($recipient)) {
                Notifications::create('MUSTANG_RECEIVED', $recipient, [
                    'mustang_name'   => $mustang->slug,
                    'mustang_url'    => $mustang->is_geno ? 'geno/'.$mustang->id : 'mustang/'.$mustang->slug,
                    'sender_name'    => $user->name,
                    'sender_url'     => $user->url,
                ]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Processes a mustang transfer.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool
     */
    public function processTransfer($data, $user) {
        DB::beginTransaction();

        try {
            $transfer = MustangTransfer::where('id', $data['transfer_id'])->active()->where('recipient_id', $user->id)->first();
            if (!$transfer) {
                throw new \Exception('Invalid transfer selected.');
            }

            if ($data['action'] == 'Accept') {
                $cooldown = Settings::get('transfer_cooldown');

                $transfer->status = 'Accepted';

                // Process the mustang move if the transfer has already been approved
                if ($transfer->is_approved) {
                    // check the cooldown saved
                    if (isset($transfer->data['cooldown'])) {
                        $cooldown = $transfer->data['cooldown'];
                    }
                    $this->moveMustang($transfer->mustang, $transfer->recipient, 'User Transfer', $cooldown);
                    if (!Settings::get('open_transfers_queue')) {
                        $transfer->data = json_encode([
                            'cooldown' => $cooldown,
                            'staff_id' => null,
                        ]);
                    }

                    // Notify sender of the successful transfer
                    Notifications::create('MUSTANG_TRANSFER_ACCEPTED', $transfer->sender, [
                        'mustang_name'   => $transfer->mustang->slug,
                        'mustang_url'    => $transfer->mustang->url,
                        'sender_name'    => $transfer->recipient->name,
                        'sender_url'     => $transfer->recipient->url,
                    ]);
                }
            } else {
                $transfer->status = 'Rejected';
                $transfer->data = json_encode([
                    'staff_id' => null,
                ]);

                // Notify sender that transfer has been rejected
                Notifications::create('MUSTANG_TRANSFER_REJECTED', $transfer->sender, [
                    'mustang_name'   => $transfer->mustang->slug,
                    'mustang_url'    => $transfer->mustang->url,
                    'sender_name'    => $transfer->recipient->name,
                    'sender_url'     => $transfer->recipient->url,
                ]);
            }
            $transfer->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Cancels a mustang transfer.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool
     */
    public function cancelTransfer($data, $user) {
        DB::beginTransaction();

        try {
            $transfer = MustangTransfer::where('id', $data['transfer_id'])->active()->where('sender_id', $user->id)->first();
            if (!$transfer) {
                throw new \Exception('Invalid transfer selected.');
            }

            $transfer->status = 'Canceled';
            $transfer->save();

            // Notify recipient of the cancelled transfer
            Notifications::create('MUSTANG_TRANSFER_CANCELED', $transfer->recipient, [
                'mustang_name'   => $transfer->mustang->slug,
                'mustang_url'    => $transfer->mustang->url,
                'sender_name'    => $transfer->sender->name,
                'sender_url'     => $transfer->sender->url,
            ]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Processes a mustang transfer in the approvals queue.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool
     */
    public function processTransferQueue($data, $user) {
        DB::beginTransaction();

        try {
            if (isset($data['transfer_id'])) {
                $transfer = MustangTransfer::where('id', $data['transfer_id'])->active()->first();
            } else {
                $transfer = $data['transfer'];
            }
            if (!$transfer) {
                throw new \Exception('Invalid transfer selected.');
            }

            if ($data['action'] == 'Approve') {
                $transfer->is_approved = 1;
                $transfer->data = json_encode([
                    'staff_id' => $user->id,
                    'cooldown' => $data['cooldown'] ?? Settings::get('transfer_cooldown'),
                ]);

                // Process the mustang move if the recipient has already accepted the transfer
                if ($transfer->status == 'Accepted') {
                    if (!$this->logAdminAction($user, 'Approved Transfer', 'Approved transfer of '.$transfer->mustang->displayname.' to '.$transfer->recipient->displayname)) {
                        throw new \Exception('Failed to log admin action.');
                    }
                    $this->moveMustang($transfer->mustang, $transfer->recipient, 'User Transfer', $data['cooldown'] ?? -1);

                    // Notify both parties of the successful transfer
                    Notifications::create('MUSTANG_TRANSFER_APPROVED', $transfer->sender, [
                        'mustang_name'   => $transfer->mustang->slug,
                        'mustang_url'    => $transfer->mustang->url,
                        'sender_name'    => $user->name,
                        'sender_url'     => $user->url,
                    ]);
                    Notifications::create('MUSTANG_TRANSFER_APPROVED', $transfer->recipient, [
                        'mustang_name'   => $transfer->mustang->slug,
                        'mustang_url'    => $transfer->mustang->url,
                        'sender_name'    => $user->name,
                        'sender_url'     => $user->url,
                    ]);
                } else {
                    if (!$this->logAdminAction($user, 'Approved Transfer', 'Approved transfer of '.$transfer->mustang->displayname.' to '.$transfer->recipient->displayname)) {
                        throw new \Exception('Failed to log admin action.');
                    }

                    // Still pending a response from the recipient
                    Notifications::create('MUSTANG_TRANSFER_ACCEPTABLE', $transfer->recipient, [
                        'mustang_name'   => $transfer->mustang->slug,
                        'mustang_url'    => $transfer->mustang->url,
                        'sender_name'    => $user->name,
                        'sender_url'     => $user->url,
                    ]);
                }
            } else {
                if (!$this->logAdminAction($user, 'Rejected Transfer', 'Rejected transfer of '.$transfer->mustang->displayname.' to '.$transfer->recipient->displayname)) {
                    throw new \Exception('Failed to log admin action.');
                }

                $transfer->status = 'Rejected';
                $transfer->reason = $data['reason'] ?? null;
                $transfer->data = json_encode([
                    'staff_id' => $user->id,
                ]);

                // Notify both parties that the request was denied
                Notifications::create('MUSTANG_TRANSFER_DENIED', $transfer->sender, [
                    'mustang_name'   => $transfer->mustang->slug,
                    'mustang_url'    => $transfer->mustang->url,
                    'sender_name'    => $user->name,
                    'sender_url'     => $user->url,
                ]);
                Notifications::create('MUSTANG_TRANSFER_DENIED', $transfer->recipient, [
                    'mustang_name'   => $transfer->mustang->slug,
                    'mustang_url'    => $transfer->mustang->url,
                    'sender_name'    => $user->name,
                    'sender_url'     => $user->url,
                ]);
            }
            $transfer->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves a mustang from one user to another.
     *
     * @param Mustang $mustang
     * @param User    $recipient
     * @param string  $data
     * @param int     $cooldown
     * @param string  $logType
     */
    public function moveMustang($mustang, $recipient, $data, $cooldown = -1, $logType = null) {
        $sender = $mustang->user;
        if (!$sender) {
            $sender = $mustang->owner_url;
        }

        // Update mustang counts if the sender has an account
        if (is_object($sender)) {
            // It's no longer theirs to feature (Selected Character extension)
            if ($sender->settings->selected_mustang_id == $mustang->id) {
                $sender->settings->selected_mustang_id = null;
            }
            $sender->settings->save();
        }

        if (is_object($recipient)) {
            if (!$mustang->is_geno) {
                $recipient->settings->is_fto = 0;
            }
            $recipient->settings->save();
        }

        // Update mustang owner, sort order and cooldown
        $mustang->sort = 0;
        if (is_object($recipient)) {
            $mustang->user_id = $recipient->id;
            $mustang->owner_url = null;
        } else {
            $mustang->owner_url = $recipient;
            $mustang->user_id = null;
        }
        if ($cooldown < 0) {
            // Add the default amount from settings
            $cooldown = Settings::get('transfer_cooldown');
        }
        if ($cooldown > 0) {
            if ($mustang->transferrable_at && $mustang->transferrable_at->isFuture()) {
                $mustang->transferrable_at->addDays($cooldown);
            } else {
                $mustang->transferrable_at = Carbon::now()->addDays($cooldown);
            }
        }
        $mustang->save();

        // Notify bookmarkers
        $mustang->notifyBookmarkers('BOOKMARK_OWNER');

        if (config('lorekeeper.settings.reset_mustang_status_on_transfer')) {
            // Reset trading status, gift art status, and writing status
            $mustang->update([
                'is_gift_art_allowed'     => 0,
                'is_gift_writing_allowed' => 0,
                'is_trading'              => 0,
            ]);
        }

        if (config('lorekeeper.settings.reset_mustang_profile_on_transfer') && !$mustang->is_geno) {
            // Reset name and profile
            $mustang->update(['name' => null]);

            // Reset profile
            $mustang->profile->update([
                'text'        => null,
                'parsed_text' => null,
            ]);
        }

        // Add a log for the ownership change
        $this->createLog(
            is_object($sender) ? $sender->id : null,
            is_object($sender) ? null : $sender,
            $recipient && is_object($recipient) ? $recipient->id : null,
            $recipient && is_object($recipient) ? $recipient->url : ($recipient ?: null),
            $mustang->id,
            $logType ? $logType : ($mustang->is_geno ? 'Geno Transferred' : 'Mustang Transferred'),
            $data,
            'user'
        );
    }

    /**
     * Checks the custom art chosen on a mustang's profile, and gets the profile fields for it.
     *
     * @param array   $data
     * @param Mustang $mustang
     *
     * @return array
     */
    private function customArtData($data, $mustang) {
        $type = $data['custom_art_type'] ?? 'none';
        $fields = ['custom_art_type' => null, 'custom_gallery_submission_id' => null, 'custom_art_url' => null, 'custom_art_credit' => null];
        if ($type == 'gallery') {
            if (!$mustang->profile->customArtChoices()->contains('id', $data['custom_gallery_submission_id'] ?? null)) {
                throw new \Exception('Please choose an accepted Gallery picture that features this mustang.');
            }
            $fields = ['custom_art_type' => 'gallery', 'custom_gallery_submission_id' => (int) $data['custom_gallery_submission_id']] + $fields;
        } elseif ($type == 'link') {
            $fields = ['custom_art_type' => 'link', 'custom_art_url' => trim($data['custom_art_url']), 'custom_art_credit' => trim($data['custom_art_credit'])] + $fields;
        }

        return $fields;
    }

    /**
     * Handles mustang data.
     *
     * @param array $data
     * @param bool  $isGeno
     *
     * @return bool|Mustang
     */
    private function handleMustang($data, $isGeno = false) {
        try {
            if ($isGeno) {
                // Bred Genos are numbered (e.g. L-004); other Genos aren't
                $data['mustang_category_id'] ??= null;
                $data['number'] ??= null;
                $data['slug'] ??= null;
                $data['species_id'] = isset($data['species_id']) && $data['species_id'] ? $data['species_id'] : null;
                $data['subtype_id'] = isset($data['subtype_id']) && $data['subtype_id'] ? $data['subtype_id'] : null;
                $data['rarity_id'] = isset($data['rarity_id']) && $data['rarity_id'] ? $data['rarity_id'] : null;
            }

            $mustangData = Arr::only(Genetics::fill($data), [
                'mustang_category_id', 'rarity_id', 'user_id',
                'number', 'slug', 'description',
                'sale_value', 'transferrable_at', 'is_visible',
                'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            ]);

            $mustangData['name'] = $data['name'] ?? null;
            if (!$isGeno) {
                $mustangData += Arr::only($data, ['registered_name', 'height']);
            }
            $mustangData['owner_url'] = isset($mustangData['user_id']) ? null : $data['owner_url'];
            $mustangData['is_sellable'] = isset($data['is_sellable']);
            $mustangData['is_tradeable'] = isset($data['is_tradeable']);
            $mustangData['is_giftable'] = isset($data['is_giftable']);
            $mustangData['is_visible'] = isset($data['is_visible']);
            $mustangData['sale_value'] = $data['sale_value'] ?? 0;
            $mustangData['is_gift_art_allowed'] = 0;
            $mustangData['is_gift_writing_allowed'] = 0;
            $mustangData['is_trading'] = 0;
            $mustangData['parsed_description'] = parse($data['description']);
            if ($isGeno) {
                $mustangData['is_geno'] = 1;
            }

            $mustang = Mustang::create($mustangData);

            // Create mustang profile row
            $mustang->profile()->create([]);

            return $mustang;
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return false;
    }

    /**
     * Handles mustang image data.
     *
     * @param array $data
     * @param bool  $isGeno
     * @param mixed $mustang
     *
     * @return Mustang           $mustang
     * @return bool|MustangImage
     */
    private function handleMustangImage($data, $mustang, $isGeno = false) {
        try {
            if ($isGeno) {
                $data['species_id'] = (isset($data['species_id']) && $data['species_id']) ? $data['species_id'] : null;
                $data['subtype_id'] = isset($data['subtype_id']) && $data['subtype_id'] ? $data['subtype_id'] : null;
                $data['rarity_id'] = (isset($data['rarity_id']) && $data['rarity_id']) ? $data['rarity_id'] : null;

                // Use default images for Genos without an image provided
                if (!isset($data['image'])) {
                    $data['image'] = public_path('images/geno.png');
                    $data['thumbnail'] = public_path('images/geno-th.png');
                    $data['extension'] = config('lorekeeper.settings.masterlist_image_format') ?? 'png';
                    $data['fullsize_extension'] = config('lorekeeper.settings.masterlist_fullsizes_format') ?? $data['extension'];
                    $data['default_image'] = true;
                    unset($data['use_cropper']);
                }
            }
            $imageData = Arr::only($data, [
                'species_id', 'subtype_id', 'rarity_id',
            ]);
            // Thumbnails are always made from the whole image
            $imageData['use_cropper'] = 0;
            $imageData['description'] = $data['image_description'] ?? null;
            $imageData['parsed_description'] = parse($imageData['description']);
            $imageData['hash'] = randomString(10);
            $imageData['fullsize_hash'] = randomString(15);
            $imageData['sort'] = 0;
            $imageData['is_valid'] = isset($data['is_valid']);
            $imageData['is_visible'] = isset($data['is_visible']);
            $imageData['extension'] = (config('lorekeeper.settings.masterlist_image_format') ?? ($data['extension'] ?? $data['image']->getClientOriginalExtension()));
            $imageData['fullsize_extension'] = (config('lorekeeper.settings.masterlist_fullsizes_format') ?? ($data['fullsize_extension'] ?? $data['image']->getClientOriginalExtension()));
            $imageData['mustang_id'] = $mustang->id;

            $image = MustangImage::create($imageData);

            // Check if entered url(s) have aliases associated with any on-site users
            $designers = array_filter($data['designer_url']); // filter null values
            foreach ($designers as $key=> $url) {
                $recipient = checkAlias($url, false);
                if (is_object($recipient)) {
                    $data['designer_id'][$key] = $recipient->id;
                    $designers[$key] = null;
                }
            }
            $artists = array_filter($data['artist_url']);  // filter null values
            foreach ($artists as $key=> $url) {
                $recipient = checkAlias($url, false);
                if (is_object($recipient)) {
                    $data['artist_id'][$key] = $recipient->id;
                    $artists[$key] = null;
                }
            }
            // Check that users with the specified id(s) exist on site
            foreach ($data['designer_id'] as $id) {
                if (isset($id) && $id) {
                    $user = User::find($id);
                    if (!$user) {
                        throw new \Exception('One or more designers is invalid.');
                    }
                }
            }
            foreach ($data['artist_id'] as $id) {
                if (isset($id) && $id) {
                    $user = $user = User::find($id);
                    if (!$user) {
                        throw new \Exception('One or more artists is invalid.');
                    }
                }
            }

            // Attach artists/designers, crediting each person or link once per role
            $credited = [];
            foreach ($data['designer_id'] as $key => $id) {
                if (($id || $data['designer_url'][$key]) && !in_array($creditKey = 'Designer|'.$id.'|'.$data['designer_url'][$key], $credited)) {
                    $credited[] = $creditKey;
                    DB::table('mustang_image_creators')->insert([
                        'mustang_image_id'   => $image->id,
                        'type'               => 'Designer',
                        'url'                => $data['designer_url'][$key],
                        'user_id'            => $id,
                    ]);
                }
            }
            foreach ($data['artist_id'] as $key => $id) {
                if (($id || $data['artist_url'][$key]) && !in_array($creditKey = 'Artist|'.$id.'|'.$data['artist_url'][$key], $credited)) {
                    $credited[] = $creditKey;
                    DB::table('mustang_image_creators')->insert([
                        'mustang_image_id'   => $image->id,
                        'type'               => 'Artist',
                        'url'                => $data['artist_url'][$key],
                        'user_id'            => $id,
                    ]);
                }
            }

            // Save image
            $this->handleImage($data['image'], $image->imageDirectory, $image->imageFileName, null, isset($data['default_image']));

            // Process and save the image itself, then make the thumbnail from the whole of it
            if (!$isGeno) {
                $this->processImage($image);
            }
            $this->makeThumbnail($image);

            // Attach features
            foreach ($data['feature_id'] as $key => $featureId) {
                if ($featureId) {
                    $feature = MustangFeature::create(['mustang_image_id' => $image->id, 'feature_id' => $featureId, 'data' => $data['feature_data'][$key]]);
                }
            }

            return $image;
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return false;
    }

    /**
     * Generates a list of features for displaying.
     *
     * @param MustangImage $image
     *
     * @return string
     */
    private function generateFeatureList($image) {
        $result = '';
        foreach ($image->features as $feature) {
            $result .= '<div>'.($feature->feature->category ? '<strong>'.$feature->feature->category->displayName.':</strong> ' : '').$feature->feature->displayName.'</div>';
        }

        return $result;
    }

    /**
     * Generates a list of image credits for displaying.
     *
     * @param MustangImage $image
     *
     * @return string
     */
    private function generateCredits($image) {
        $result = ['designers' => '', 'artists' => ''];
        foreach ($image->designers as $designer) {
            $result['designers'] .= '<div>'.$designer->displayLink().'</div>';
        }
        foreach ($image->artists as $artist) {
            $result['artists'] .= '<div>'.$artist->displayLink().'</div>';
        }

        return $result;
    }
}
