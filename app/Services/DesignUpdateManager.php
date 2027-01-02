<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Helpers\Genetics;
use App\Models\Currency\Currency;
use App\Models\Feature\Feature;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangFeature;
use App\Models\Mustang\MustangImage;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

class DesignUpdateManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Design Update Manager
    |--------------------------------------------------------------------------
    |
    | Handles creation and modification of design update data.
    |
    */

    /**
     * Creates a mustang design update request (or a Geno design approval request).
     *
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool|MustangDesignUpdate
     */
    public function createDesignUpdateRequest($mustang, $user) {
        DB::beginTransaction();

        try {
            if ($mustang->user_id != $user->id) {
                throw new \Exception('You do not own this mustang.');
            }
            if (MustangDesignUpdate::where('mustang_id', $mustang->id)->active()->exists()) {
                throw new \Exception('This '.($mustang->is_geno ? 'Geno' : 'mustang').' already has an existing request. Please update that one, or delete it before creating a new one.');
            }
            if (!$mustang->isAvailable) {
                throw new \Exception('This '.($mustang->is_geno ? 'Geno' : 'mustang').' is currently in an open trade or transfer. Please cancel the trade or transfer before creating a design update.');
            }

            $data = [
                'user_id'       => $user->id,
                'mustang_id'    => $mustang->id,
                'status'        => 'Draft',
                'hash'          => randomString(10),
                'fullsize_hash' => randomString(15),
                'update_type'   => $mustang->is_geno ? 'Geno' : 'Mustang',
                // A registration starts with the current title, so the owner can keep it and only change the artwork.
                // It has no Traits step: registering doesn't change a mustang's traits
                'registered_name' => $mustang->is_geno ? null : $mustang->registered_name,
                'has_features'    => $mustang->is_geno ? 0 : 1,

                // Set some data based on the mustang's existing stats
                'species_id'    => $mustang->image->species_id,
                'subtype_id'    => $mustang->image->subtype_id,
            ];

            $request = MustangDesignUpdate::create($data);

            return $this->commitReturn($request);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves every section of a draft. A section with a problem doesn't stop the others from saving.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     *
     * @return array|null the problems in each section, or null if the request isn't a draft
     */
    public function saveRequest($data, $request) {
        DB::beginTransaction();

        // Locked so that sending the form twice can't return the same add-ons twice
        $request = MustangDesignUpdate::where('id', $request->id)->lockForUpdate()->first();
        if (!$request || $request->status != 'Draft') {
            DB::rollBack();

            return null;
        }

        $problems = ['image' => $this->checkArtwork($data, $request)];
        $sections = ['image' => 'saveRequestImage'] + ($request->isRegistration ? [] : ['traits' => 'saveRequestFeatures'])
            + ['addons' => 'saveRequestAddons', 'comments' => 'saveRequestComment'];
        foreach ($sections as $section => $method) {
            // Each starts from what's saved, so that one which fails leaves nothing behind for the next
            $manager = new self;
            if (!$manager->$method($data, $request->fresh())) {
                $problems[$section] = array_merge($problems[$section] ?? [], $manager->errors()->get('error'));
            }
        }
        DB::commit();

        return array_filter($problems);
    }

    /**
     * Saves the comment section of a mustang design update request.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     *
     * @return bool
     */
    public function saveRequestComment($data, $request) {
        DB::beginTransaction();

        try {
            // Update the comments section
            $request->comments = (isset($data['comments']) && $data['comments']) ? $data['comments'] : null;
            $request->has_comments = 1;
            $request->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves the image upload section of a mustang design update request.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     * @param bool                $isAdmin
     *
     * @return bool
     */
    public function saveRequestImage($data, $request, $isAdmin = false) {
        DB::beginTransaction();

        try {
            // Staff can't change a registration's title, only the owner while it's a draft
            if ($request->isRegistration && !$isAdmin) {
                $request->registered_name = $data['registered_name'] ?? null;
            }

            if ($badLinks = $this->badLinks($data)) {
                throw new \Exception($badLinks);
            }

            $imageData = [];
            if (!$isAdmin && isset($data['image'])) {
                if (config('lorekeeper.settings.store_masterlist_fullsizes')) {
                    $imageData['extension'] = config('lorekeeper.settings.masterlist_fullsizes_format') ?? $data['image']->getClientOriginalExtension();
                } else {
                    $imageData['extension'] = config('lorekeeper.settings.masterlist_image_format') ?? $data['image']->getClientOriginalExtension();
                }
                $imageData['has_image'] = true;
            }
            // Registration artwork: whether the mustang's background shows behind it
            if (!$isAdmin && $request->isRegistration && array_key_exists('show_background', $data)) {
                $imageData['show_background'] = (bool) $data['show_background'];
            }
            $request->fill($imageData)->save();

            if (isset($data['artist_id']) || isset($data['designer_id'])) {
                $request->designers()->delete();
                $request->artists()->delete();
            }

            // A registration is new art of the same horse, so only its artists are credited
            $designerIds = $request->isRegistration ? [] : ($data['designer_id'] ?? []);
            $artistIds = $data['artist_id'] ?? [];
            foreach (array_merge($designerIds, $artistIds) as $id) {
                if ($id && !User::find($id)) {
                    throw new \Exception('One or more designers or artists is invalid.');
                }
            }
            // Each person or link is credited once per role
            $credited = [];
            foreach (['Designer' => $designerIds, 'Artist' => $artistIds] as $type => $ids) {
                $urls = $data[strtolower($type).'_url'] ?? [];
                foreach ($ids as $key => $id) {
                    if (($id || ($urls[$key] ?? null)) && !in_array($creditKey = $type.'|'.$id.'|'.($urls[$key] ?? ''), $credited)) {
                        $credited[] = $creditKey;
                        DB::table('mustang_image_creators')->insert([
                            'mustang_image_id'   => $request->id,
                            'type'               => $type,
                            'mustang_type'       => 'Update',
                            'url'                => $urls[$key] ?? null,
                            'user_id'            => $id ?: null,
                        ]);
                    }
                }
            }

            // Save the image, and make its thumbnail from the whole of it
            if (!$isAdmin && isset($data['image'])) {
                $this->handleImage($data['image'], $request->imageDirectory, $request->imageFileName);
                (new MustangManager)->makeThumbnail($request);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves the addons section of a mustang design update request.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     *
     * @return bool
     */
    public function saveRequestAddons($data, $request) {
        DB::beginTransaction();

        try {
            $requestData = $request->data;
            // First return any item stacks associated with this request
            if (isset($requestData['user']) && isset($requestData['user']['user_items'])) {
                foreach ($requestData['user']['user_items'] as $userItemId=> $quantity) {
                    $userItemRow = UserItem::find($userItemId);
                    if (!$userItemRow) {
                        throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                    }
                    if ($userItemRow->update_count < $quantity) {
                        throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                    }
                    $userItemRow->update_count -= $quantity;
                    $userItemRow->save();
                }
            }

            // Also return any currency associated with this request
            // This is stored in the data attribute
            $currencyManager = new CurrencyManager;
            if (isset($requestData['user']) && isset($requestData['user']['currencies'])) {
                foreach ($requestData['user']['currencies'] as $currencyId=> $quantity) {
                    $currencyManager->creditCurrency(null, $request->user, null, null, $currencyId, $quantity);
                }
            }
            if (isset($requestData['mustang']) && isset($requestData['mustang']['currencies'])) {
                foreach ($requestData['mustang']['currencies'] as $currencyId=> $quantity) {
                    $currencyManager->creditCurrency(null, $request->mustang, null, null, $currencyId, $quantity);
                }
            }

            $userAssets = createAssetsArray();
            $mustangAssets = createAssetsArray(true);

            // Attach items. Technically, the user doesn't lose ownership of the item - we're just adding an additional holding field.
            // We're also not going to add logs as this might add unnecessary fluff to the logs and the items still belong to the user.
            // Perhaps later I'll add a way to locate items that are being held by updates/trades.
            if (isset($data['stack_id'])) {
                foreach ($data['stack_id'] as $stackId) {
                    $stack = UserItem::with('item')->find($stackId);
                    if (!$stack || $stack->user_id != $request->user_id) {
                        throw new \Exception('Invalid item selected.');
                    }
                    if (!isset($data['stack_quantity'][$stackId])) {
                        throw new \Exception('Invalid quantity selected.');
                    }
                    $stack->update_count += $data['stack_quantity'][$stackId];
                    $stack->save();

                    addAsset($userAssets, $stack, $data['stack_quantity'][$stackId]);
                }
            }

            // Attach currencies.
            if (isset($data['currency_id'])) {
                foreach ($data['currency_id'] as $holderKey=> $currencyIds) {
                    $holder = explode('-', $holderKey);
                    $holderType = $holder[0];
                    $holderId = $holder[1];

                    // The holder can be obtained from the request, but for sanity's sake we're going to perform a check
                    $holder = ($holderType == 'user' ? User::find($holderId) : Mustang::find($holderId));
                    if ($holderType == 'user' && $holder->id != $request->user_id) {
                        throw new \Exception('Error attaching currencies to this request. (1)');
                    } elseif ($holderType == 'mustang' && $holder->id != $request->mustang_id) {
                        throw new \Exception('Error attaching currencies to this request. (2)');
                    }

                    foreach ($currencyIds as $key=> $currencyId) {
                        $currency = Currency::find($currencyId);
                        if (!$currency) {
                            throw new \Exception('Invalid currency selected.');
                        }
                        if (!$currencyManager->debitCurrency($holder, null, null, null, $currency, $data['currency_quantity'][$holderKey][$key])) {
                            throw new \Exception('Invalid currency/quantity selected.');
                        }

                        if ($holderType == 'user') {
                            addAsset($userAssets, $currency, $data['currency_quantity'][$holderKey][$key]);
                        } else {
                            addAsset($mustangAssets, $currency, $data['currency_quantity'][$holderKey][$key]);
                        }
                    }
                }
            }

            $request->has_addons = 1;
            $request->data = json_encode([
                'user'      => Arr::only(getDataReadyAssets($userAssets), ['user_items', 'currencies']),
                'mustang'   => Arr::only(getDataReadyAssets($mustangAssets), ['currencies']),
            ]);
            $request->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves the mustang features (traits) section of a mustang design update request.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     *
     * @return bool
     */
    public function saveRequestFeatures($data, $request) {
        DB::beginTransaction();

        try {
            if (!($request->mustang->is_geno && $request->mustang->image->species_id) && !isset($data['species_id'])) {
                throw new \Exception('Please select a species.');
            }
            $species = ($request->mustang->is_geno && $request->mustang->image->species_id) ? $request->mustang->image->species : Species::find($data['species_id']);
            if (isset($data['subtype_id']) && $data['subtype_id']) {
                $subtype = ($request->mustang->is_geno && $request->mustang->image->subtype_id) ? $request->mustang->image->subtype : Subtype::find($data['subtype_id']);
            } else {
                $subtype = null;
            }
            if (!$species) {
                throw new \Exception('Invalid species selected.');
            }
            if ($subtype && $subtype->species_id != $species->id) {
                throw new \Exception('Build does not match the species.');
            }

            $height = ($data['height'] ?? null) ?: null;
            if ($height && !isset(Mustang::heights()[$height])) {
                throw new \Exception('Invalid height selected.');
            }

            // Clear old features
            $request->features()->delete();

            // Attach features
            // We'll do the compulsory ones at the time of approval.

            $features = Feature::whereIn('id', $data['feature_id'] ?? [])->get()->keyBy('id');

            foreach ($data['feature_id'] ?? [] as $key => $featureId) {
                if (!$featureId) {
                    continue;
                }

                // Skip the feature if it's not the correct species.
                if ($features[$featureId]->species_id && $features[$featureId]->species_id != $species->id) {
                    continue;
                }

                $feature = MustangFeature::create(['mustang_image_id' => $request->id, 'feature_id' => $featureId, 'data' => $data['feature_data'][$key], 'mustang_type' => 'Update']);
            }

            // Update other stats
            $request->species_id = $species->id;
            $request->subtype_id = $subtype ? $subtype->id : null;
            $request->height = $height;
            $request->has_features = 1;
            $request->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Submit a mustang design update request to the approval queue.
     *
     * @param MustangDesignUpdate $request
     *
     * @return bool
     */
    public function submitRequest($request) {
        DB::beginTransaction();

        try {
            // Locked so that sending the form twice can't charge the fee twice
            $request = MustangDesignUpdate::where('id', $request->id)->lockForUpdate()->first();
            if (!$request || $request->status != 'Draft') {
                throw new \Exception('This request cannot be resubmitted to the queue.');
            }

            // Recheck and set update type, as insurance/in case of pre-existing drafts
            if ($request->mustang->is_geno) {
                $request->update_type = 'Geno';
            } else {
                $request->update_type = 'Mustang';
            }
            if ($request->update_type == 'Mustang') {
                if (!$request->registered_name) {
                    throw new \Exception('Please choose a Registered Title in the Artwork section.');
                }
                $this->checkTitle($request->registered_name, $request);
                $this->chargeFee($request);
            }

            // We've done validation and all section by section,
            // so it's safe to simply set the status to Pending here
            $request->status = 'Pending';
            if (!$request->submitted_at) {
                $request->submitted_at = Carbon::now();
            }
            $request->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Approves a mustang design update request and processes it.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     * @param User                $user
     *
     * @return bool
     */
    public function approveRequest($data, $request, $user) {
        DB::beginTransaction();

        try {
            if ($request->status != 'Pending') {
                throw new \Exception('This request cannot be processed.');
            }
            if (!isset($data['mustang_category_id'])) {
                throw new \Exception('Please select a mustang category.');
            }
            if (!isset($data['number'])) {
                throw new \Exception('Please enter a mustang number.');
            }
            if (!isset($data['slug']) || Mustang::where('slug', $data['slug'])->where('id', '!=', $request->mustang_id)->exists()) {
                throw new \Exception('Please enter a unique mustang code.');
            }

            if (!$this->logAdminAction($user, 'Approved Design Update', 'Approved design update <a href="'.$request->url.'">#'.$request->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            $this->consumeAddons($request, $user);

            // The player can choose the height when they submit, and staff can change it
            $data += ['height' => $request->mustang->height ?? $request->height];

            // Save what staff corrected before the request is turned into a mustang
            $changes = $request->mustang->is_geno && !empty($data['edit_geno']) ? $this->editGeno($data, $request, $user) : null;

            // Create a new image with the request data
            $image = MustangImage::create([
                'mustang_id'         => $request->mustang_id,
                'is_visible'         => 1,
                'hash'               => $request->hash,
                'fullsize_hash'      => $request->fullsize_hash ? $request->fullsize_hash : randomString(15),
                'extension'          => config('lorekeeper.settings.masterlist_image_format') != null ? config('lorekeeper.settings.masterlist_image_format') : $request->extension,
                'fullsize_extension' => config('lorekeeper.settings.masterlist_fullsizes_format') != null ? config('lorekeeper.settings.masterlist_fullsizes_format') : $request->extension,
                'use_cropper'        => 0,
                'species_id'         => $request->species_id,
                'subtype_id'         => ($request->mustang->is_geno && isset($request->mustang->image->subtype_id)) ? $request->mustang->image->subtype_id : $request->subtype_id,
                'sort'               => 0,
            ]);

            // Shift the image credits over to the new image
            $request->designers()->update(['mustang_type' => 'Mustang', 'mustang_image_id' => $image->id]);
            $request->artists()->update(['mustang_type' => 'Mustang', 'mustang_image_id' => $image->id]);

            // Add the compulsory features
            if ($request->mustang->is_geno) {
                foreach ($request->mustang->image->features as $feature) {
                    MustangFeature::create(['mustang_image_id' => $image->id, 'feature_id' => $feature->feature_id, 'data' => $feature->data, 'mustang_type' => 'Mustang']);
                }
            }

            // Shift the image features over to the new image
            $request->rawFeatures()->update(['mustang_image_id' => $image->id, 'mustang_type' => 'Mustang']);

            // Make the image directory if it doesn't exist
            if (!file_exists($image->imagePath)) {
                // Create the directory.
                if (!mkdir($image->imagePath, 0755, true)) {
                    $this->setError('error', 'Failed to create image directory.');

                    return false;
                }
                chmod($image->imagePath, 0755);
            }

            // Move the image file to the new image
            File::move($request->imagePath.'/'.$request->imageFileName, $image->imagePath.'/'.$image->imageFileName);
            if (file_exists($request->thumbnailPath.'/'.$request->thumbnailFileName)) {
                unlink($request->thumbnailPath.'/'.$request->thumbnailFileName);
            }
            // Process and save the image, then make the thumbnail from the whole of it
            (new MustangManager)->processImage($image);
            (new MustangManager)->makeThumbnail($image);

            // Set mustang data and other info such as cooldown time, resell cost and terms etc.
            // since those might be updated with the new design update
            if (isset($data['transferrable_at'])) {
                $request->mustang->transferrable_at = $data['transferrable_at'];
            }
            $request->mustang->mustang_category_id = $data['mustang_category_id'];
            $request->mustang->number = $data['number'];
            $request->mustang->slug = $data['slug'];
            $request->mustang->fill(Arr::only($data, ['name', 'registered_name', 'height']));

            $request->mustang->description = $data['description'];
            $request->mustang->parsed_description = parse($data['description']);

            $request->mustang->is_sellable = isset($data['is_sellable']);
            $request->mustang->is_tradeable = isset($data['is_tradeable']);
            $request->mustang->is_giftable = isset($data['is_giftable']);
            $request->mustang->sale_value = $data['sale_value'] ?? 0;

            // Invalidate old image if desired
            if (isset($data['invalidate_old'])) {
                $request->mustang->image->is_valid = 0;
                $request->mustang->image->save();
            }

            // Note old image to delete it
            if (config('lorekeeper.extensions.remove_geno_image') && $request->mustang->is_geno && $data['remove_geno_image'] == 2) {
                $oldImage = $request->mustang->image;
            }

            // Hide the Geno placeholder image if desired
            if (config('lorekeeper.extensions.remove_geno_image') && $request->mustang->is_geno && $data['remove_geno_image'] == 1) {
                $request->mustang->image->is_visible = 0;
                $request->mustang->image->save();
            }

            // Set new image if desired
            if (isset($data['set_active'])) {
                $request->mustang->mustang_image_id = $image->id;
            }

            // Final recheck and setting of update type, as insurance
            if ($request->mustang->is_geno) {
                $request->update_type = 'Geno';
            } else {
                $request->update_type = 'Mustang';
            }
            $request->save();

            // Add a log for the mustang and user
            (new MustangManager)->createLog($user->id, null, $request->mustang->user_id, $request->mustang->user->url, $request->mustang->id, $request->update_type == 'Geno' ? 'Geno Design Approved' : 'Mustang Design Updated', '[#'.$image->id.']', 'mustang');
            (new MustangManager)->createLog($user->id, null, $request->mustang->user_id, $request->mustang->user->url, $request->mustang->id, $request->update_type == 'Geno' ? 'Geno Design Approved' : 'Mustang Design Updated', '[#'.$image->id.']', 'user');

            // If this is for a Geno, set user's FTO status and the Geno status of the slot
            // and clear the mustang's name
            if ($request->mustang->is_geno) {
                if (config('lorekeeper.settings.clear_geno_name_on_approval') && !isset($data['name'])) {
                    $request->mustang->name = null;
                }
                $request->mustang->is_geno = 0;
                $request->user->settings->is_fto = 0;
                $request->user->settings->save();

                // Delete the Geno placeholder image if desired
                if (config('lorekeeper.extensions.remove_geno_image') && $data['remove_geno_image'] == 2) {
                    $mustangManager = new MustangManager;
                    if (!$mustangManager->deleteImage($oldImage, $user, true)) {
                        foreach ($mustangManager->errors()->getMessages()['error'] as $error) {
                            flash($error)->error();
                        }
                        throw new \Exception('Failed to delete Geno image.');
                    }
                }
            }
            $request->mustang->save();

            // Set status to approved
            $request->staff_id = $user->id;
            $request->status = 'Approved';
            $request->save();

            // Notify the user
            $showChanges = $changes && !empty($data['notify_changes']);
            Notifications::create($showChanges ? 'DESIGN_APPROVED_CHANGED' : 'DESIGN_APPROVED', $request->user, [
                'design_url'    => $request->url,
                'mustang_url'   => $request->mustang->url,
                'name'          => $request->mustang->fullName,
            ] + ($showChanges ? ['changes' => e($user->name).' '.$changes] : []));

            // Notify bookmarkers
            $request->mustang->notifyBookmarkers('BOOKMARK_IMAGE');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Rejects a mustang design update request and processes it.
     * Rejection can be a soft rejection (reopens the request so the user can edit it and resubmit)
     * or a hard rejection (takes the request out of the queue completely).
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     * @param User                $user
     * @param bool                $forceReject
     * @param mixed               $notification
     *
     * @return bool
     */
    public function rejectRequest($data, $request, $user, $forceReject = false, $notification = true) {
        DB::beginTransaction();

        try {
            if (!$forceReject && $request->status != 'Pending') {
                throw new \Exception('This request cannot be processed.');
            }

            if (!$this->logAdminAction($user, 'Rejected Design Update', 'Rejected design update <a href="'.$request->url.'">#'.$request->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            // This hard rejects the request - items/currency are returned to user
            // and the user will need to open a new request to resubmit.
            // Use when rejecting a request the user shouldn't have submitted at all.

            $requestData = $request->data;
            // Return all added items/currency
            if (isset($requestData['user']) && isset($requestData['user']['user_items'])) {
                foreach ($requestData['user']['user_items'] as $userItemId=> $quantity) {
                    $userItemRow = UserItem::find($userItemId);
                    if (!$userItemRow) {
                        throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                    }
                    if ($userItemRow->update_count < $quantity) {
                        throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                    }
                    $userItemRow->update_count -= $quantity;
                    $userItemRow->save();
                }
            }

            $currencyManager = new CurrencyManager;
            if (isset($requestData['user']['currencies']) && $requestData['user']['currencies']) {
                foreach ($requestData['user']['currencies'] as $currencyId=> $quantity) {
                    $currency = Currency::find($currencyId);
                    if (!$currency) {
                        throw new \Exception('Cannot return an invalid currency. ('.$currencyId.')');
                    }
                    if (!$currencyManager->creditCurrency(null, $request->user, null, null, $currency, $quantity)) {
                        throw new \Exception('Could not return currency to user. ('.$currencyId.')');
                    }
                }
            }
            if (isset($requestData['mustang']['currencies']) && $requestData['mustang']['currencies']) {
                foreach ($requestData['mustang']['currencies'] as $currencyId=> $quantity) {
                    $currency = Currency::find($currencyId);
                    if (!$currency) {
                        throw new \Exception('Cannot return an invalid currency. ('.$currencyId.')');
                    }
                    if (!$currencyManager->creditCurrency(null, $request->mustang, null, null, $currency, $quantity)) {
                        throw new \Exception('Could not return currency to mustang. ('.$currencyId.')');
                    }
                }
            }

            $this->refundFee($request);

            // Set staff comment and status
            $request->staff_id = $user->id;
            $request->staff_comments = $data['staff_comments'] ?? null;
            $request->status = 'Rejected';
            $request->save();

            if ($notification) {
                // Notify the user
                Notifications::create('DESIGN_REJECTED', $request->user, [
                    'design_url'    => $request->url,
                    'mustang_url'   => $request->mustang->url,
                    'name'          => $request->mustang->fullName,
                ]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Cancels a mustang design update request.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     * @param User                $user
     *
     * @return bool
     */
    public function cancelRequest($data, $request, $user) {
        DB::beginTransaction();

        try {
            if ($request->status != 'Pending') {
                throw new \Exception('This request cannot be processed.');
            }

            if (!$this->logAdminAction($user, 'Cancelled Design Update', 'Cancelled design update <a href="'.$request->url.'">#'.$request->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            // Soft removes the request from the queue -
            // it preserves all the data entered, but allows the staff member
            // to add a comment to it. Status is returned to Draft status.
            // Use when rejecting a request that just requires minor modifications to approve.

            $this->refundFee($request);

            // Set staff comment and status
            $request->staff_id = $user->id;
            $request->staff_comments = $data['staff_comments'] ?? null;
            $request->status = 'Draft';
            if (!isset($data['preserve_queue'])) {
                $request->submitted_at = null;
            }
            $request->save();

            // Notify the user
            Notifications::create('DESIGN_CANCELED', $request->user, [
                'design_url'    => $request->url,
                'mustang_url'   => $request->mustang->url,
                'name'          => $request->mustang->fullName,
            ]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a mustang design update request.
     *
     * @param MustangDesignUpdate $request
     *
     * @return bool
     */
    public function deleteRequest($request) {
        DB::beginTransaction();

        try {
            if ($request->status != 'Draft') {
                throw new \Exception('This request cannot be processed.');
            }

            // Deletes the request entirely, including images and etc.
            // This returns any attached items/currency
            // Mustangs with an open draft request cannot be transferred (due to attached items/currency),
            // so this is necessary to transfer a mustang

            $requestData = $request->data;
            // Return all added items/currency
            if (isset($requestData['user']) && isset($requestData['user']['user_items'])) {
                foreach ($requestData['user']['user_items'] as $userItemId=> $quantity) {
                    $userItemRow = UserItem::find($userItemId);
                    if (!$userItemRow) {
                        throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                    }
                    if ($userItemRow->update_count < $quantity) {
                        throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                    }
                    $userItemRow->update_count -= $quantity;
                    $userItemRow->save();
                }
            }

            $currencyManager = new CurrencyManager;
            if (isset($requestData['user']['currencies']) && $requestData['user']['currencies']) {
                foreach ($requestData['user']['currencies'] as $currencyId=> $quantity) {
                    $currency = Currency::find($currencyId);
                    if (!$currency) {
                        throw new \Exception('Cannot return an invalid currency. ('.$currencyId.')');
                    }
                    if (!$currencyManager->creditCurrency(null, $request->user, null, null, $currency, $quantity)) {
                        throw new \Exception('Could not return currency to user. ('.$currencyId.')');
                    }
                }
            }
            if (isset($requestData['mustang']['currencies']) && $requestData['mustang']['currencies']) {
                foreach ($requestData['mustang']['currencies'] as $currencyId=> $quantity) {
                    $currency = Currency::find($currencyId);
                    if (!$currency) {
                        throw new \Exception('Cannot return an invalid currency. ('.$currencyId.')');
                    }
                    if (!$currencyManager->creditCurrency(null, $request->mustang, null, null, $currency, $quantity)) {
                        throw new \Exception('Could not return currency to mustang. ('.$currencyId.')');
                    }
                }
            }

            // Delete the request
            $request->rawFeatures()->delete();
            $request->designers()->delete();
            $request->artists()->delete();
            $request->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Gives back a registration fee, when staff reject a request or send it back to be edited.
     *
     * @param MustangDesignUpdate $request
     */
    public function refundFee($request) {
        if (!$request->fee_amount) {
            return;
        }
        $currency = Currency::find($request->fee_currency_id);
        if (!$currency || !(new CurrencyManager)->creditCurrency(null, $request->user, 'Registration Fee Refund', 'Refund for <a href="'.$request->url.'">registration #'.$request->id.'</a>', $currency, $request->fee_amount)) {
            throw new \Exception('Could not refund the registration fee.');
        }
        $request->fee_currency_id = null;
        $request->fee_amount = null;
        $request->save();
    }

    /**
     * Approves a registration: the mustang gets the new Registered Title, and the artwork in its Registration tab.
     * The base artwork stays the mustang's masterlist image, and its traits are unchanged.
     *
     * @param MustangDesignUpdate $request
     * @param User                $user
     *
     * @return bool
     */
    public function approveRegistration($request, $user) {
        DB::beginTransaction();

        try {
            $request = MustangDesignUpdate::where('id', $request->id)->lockForUpdate()->first();
            if (!$request || $request->status != 'Pending' || !$request->isRegistration) {
                throw new \Exception('This request cannot be processed.');
            }
            $mustang = Mustang::where('id', $request->mustang_id)->lockForUpdate()->first();
            if (!$mustang || !$mustang->image) {
                throw new \Exception('This mustang no longer exists.');
            }
            if (!$request->registered_name) {
                throw new \Exception('This request has no Registered Title. Please send it back so the owner can add one.');
            }
            if (Mustang::where('registered_name', $request->registered_name)->where('id', '!=', $mustang->id)->exists()) {
                throw new \Exception('Another mustang has the title '.e($request->registered_name).' now. Please send the request back so the owner can choose another.');
            }
            if (!$request->has_image || !file_exists($request->imagePath.'/'.$request->imageFileName)) {
                throw new \Exception('This request\'s artwork is missing. Please send it back so the owner can upload it again.');
            }
            if (!$this->logAdminAction($user, 'Approved Design Update', 'Approved registration <a href="'.$request->url.'">#'.$request->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            $this->consumeAddons($request, $user);

            // The registration art describes the same horse, so it shares the base artwork's species, build, design credits and traits
            $base = $mustang->image;
            $image = MustangImage::create([
                'mustang_id'         => $mustang->id,
                'is_visible'         => 1,
                'is_valid'           => 1,
                'hash'               => $request->hash,
                'fullsize_hash'      => $request->fullsize_hash ?: randomString(15),
                'extension'          => config('lorekeeper.settings.masterlist_image_format') ?? $request->extension,
                'fullsize_extension' => config('lorekeeper.settings.masterlist_fullsizes_format') ?? $request->extension,
                'use_cropper'        => 0,
                'species_id'         => $base->species_id,
                'subtype_id'         => $base->subtype_id,
                'sort'               => 0,
                'show_background'    => $request->show_background,
            ]);
            $request->artists()->update(['mustang_type' => 'Mustang', 'mustang_image_id' => $image->id]);
            $request->designers()->delete();
            foreach ($base->designers as $designer) {
                DB::table('mustang_image_creators')->insert(['mustang_image_id' => $image->id, 'type' => 'Designer', 'mustang_type' => 'Mustang', 'url' => $designer->url, 'user_id' => $designer->user_id]);
            }
            foreach ($base->features as $feature) {
                MustangFeature::create(['mustang_image_id' => $image->id, 'feature_id' => $feature->feature_id, 'data' => $feature->data, 'mustang_type' => 'Mustang']);
            }

            if (!file_exists($image->imagePath) && !mkdir($image->imagePath, 0755, true)) {
                throw new \Exception('Failed to create image directory.');
            }
            File::move($request->imagePath.'/'.$request->imageFileName, $image->imagePath.'/'.$image->imageFileName);
            if (file_exists($request->thumbnailPath.'/'.$request->thumbnailFileName)) {
                unlink($request->thumbnailPath.'/'.$request->thumbnailFileName);
            }
            $manager = new MustangManager;
            $manager->processImage($image);
            $manager->makeThumbnail($image);

            $oldTitle = $mustang->registered_name;
            $mustang->registration_image_id = $image->id;
            $mustang->registered_name = $request->registered_name;
            $mustang->save();

            $manager->createLog($user->id, null, $mustang->user_id, $mustang->user->url, $mustang->id, 'Mustang Registered', '[#'.$image->id.']', 'mustang', true, ['registered_name' => $oldTitle], ['registered_name' => $mustang->registered_name]);
            $manager->createLog($user->id, null, $mustang->user_id, $mustang->user->url, $mustang->id, 'Mustang Registered', '[#'.$image->id.']', 'user');

            $request->staff_id = $user->id;
            $request->status = 'Approved';
            $request->save();

            Notifications::create('DESIGN_APPROVED', $request->user, [
                'design_url'    => $request->url,
                'mustang_url'   => $mustang->url,
                'name'          => $mustang->fullName,
            ]);
            $mustang->notifyBookmarkers('BOOKMARK_IMAGE');

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Lists the traits a Geno will have once its request is approved: the ones it came with, then the ones its owner chose.
     *
     * @param MustangDesignUpdate $request
     *
     * @return \Illuminate\Support\Collection
     */
    public function genoTraits($request) {
        $traits = fn ($type, $id) => MustangFeature::with('feature')->where('mustang_type', $type)->where('mustang_image_id', $id)->orderBy('id')->get();

        return $traits('Mustang', $request->mustang->mustang_image_id)->concat($traits('Update', $request->id));
    }

    /**
     * Checks a draft's title and picture. Any that can't be used are taken out of the data, so the rest can still be saved.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     *
     * @return array
     */
    private function checkArtwork(&$data, $request) {
        $problems = [];
        if ($request->isRegistration) {
            $title = trim((string) ($data['registered_name'] ?? ''));
            try {
                if (mb_strlen($title) > 100) {
                    throw new \Exception('The Registered Title can be up to 100 characters.');
                }
                if ($title !== '') {
                    $this->checkTitle($title, $request);
                }
                $data['registered_name'] = $title === '' ? null : $title;
            } catch (\Exception $e) {
                $problems[] = $e->getMessage();
                $data['registered_name'] = $request->registered_name;
            }
        }
        // Without these, the credits stay as they were
        if ($badLinks = $this->badLinks($data)) {
            $problems[] = $badLinks;
            unset($data['designer_id'], $data['designer_url'], $data['artist_id'], $data['artist_url']);
        }
        if (isset($data['image'])) {
            // A Geno's approved design becomes its base artwork, so it must be exactly the artwork size. Registration artwork can be any size
            $validator = Validator::make(
                ['image' => $data['image']],
                ['image' => $request->isRegistration ? 'mimes:jpeg,gif,png' : 'mimes:jpeg,jpg,gif,png|max:20480|'.MustangImage::artSizeRule()],
                MustangImage::artSizeMessages()
            );
            if ($validator->fails()) {
                $problems = array_merge($problems, $validator->errors()->all());
                unset($data['image']);
            }
        }

        return $problems;
    }

    /**
     * Explains which of the links in a request's credits aren't links.
     *
     * @param array $data
     *
     * @return string|null
     */
    private function badLinks($data) {
        $links = array_filter(array_merge(array_values($data['designer_url'] ?? []), array_values($data['artist_url'] ?? [])));
        $bad = array_filter($links, fn ($link) => Validator::make(['link' => $link], ['link' => 'url'])->fails());

        return $bad ? 'The credits weren\'t changed, because these aren\'t full links: '.e(implode(', ', $bad)).'. A link starts with https://.' : null;
    }

    /**
     * Saves the details staff corrected while approving a Geno.
     *
     * @param array               $data
     * @param MustangDesignUpdate $request
     * @param User                $user    the staff member approving it
     *
     * @return string|null what changed, such as "changed Build to Standard", or null if nothing did
     */
    private function editGeno($data, $request, $user) {
        $mustang = $request->mustang;
        $changed = [];
        $old = [];
        $new = [];

        // If only the genotype was changed, a phenotype that came from the old one is worked out again
        if (trim((string) ($data['genotype'] ?? '')) !== trim((string) $mustang->genotype)) {
            if (($data['phenotype'] ?? null) == $mustang->phenotype && $mustang->phenotype == Genetics::read($mustang->genotype)['phenotype']) {
                $data['phenotype'] = null;
            }
            $data = Genetics::fill($data);
        }

        // The height the player chose is what staff see first
        $mustang->height ??= $request->height;

        $fields = [
            'name'        => 'Name', 'registered_name' => 'Registered Title', 'height' => 'Height',
            'sex'         => 'Sex', 'temperament' => 'Temperament', 'breed' => 'Breed',
            'genotype'    => 'Genotype', 'phenotype' => 'Phenotype', 'anomaly' => 'Abnormality',
        ];
        foreach ($fields as $field => $label) {
            $value = trim((string) ($data[$field] ?? ''));
            $value = $value === '' ? null : $value;
            // Filling in a height the player left empty isn't a correction
            if (!array_key_exists($field, $data) || $value === $mustang->$field || (string) $value === (string) $mustang->$field || ($field == 'height' && !$mustang->height)) {
                continue;
            }
            $changed[] = $label.' to '.e($value === null ? 'none' : $value.($field == 'height' ? 'hh' : ''));
            $old[$field] = $mustang->$field;
            $new[$field] = $value;
            $mustang->$field = $value;
        }

        $image = $mustang->image;
        $oldBuild = $image->subtype_id ?: $request->subtype_id;
        $newBuild = ($data['subtype_id'] ?? null) ?: null;
        if ($newBuild != $oldBuild) {
            $name = fn ($id) => $id ? Subtype::where('id', $id)->value('name') : null;
            $changed[] = 'Build to '.e($name($newBuild) ?? 'none');
            $old['build'] = $name($oldBuild);
            $new['build'] = $name($newBuild);
            $image->update(['subtype_id' => $newBuild]);
            $request->subtype_id = $newBuild;
        }

        // Traits are matched up with the ones the Geno has. What's left over was added or removed
        $added = [];
        $removed = [];
        $left = $this->genoTraits($request);
        $before = $left->map(fn ($trait) => $trait->feature?->name.($trait->data ? ' ('.$trait->data.')' : ''))->implode(', ');
        foreach ($data['feature_id'] ?? [] as $key => $featureId) {
            if (!$featureId) {
                continue;
            }
            $info = trim((string) ($data['feature_data'][$key] ?? ''));
            $info = $info === '' ? null : $info;
            $index = $left->search(fn ($trait) => $trait->feature_id == $featureId && (string) $trait->data === (string) $info);
            if ($index === false) {
                $index = $left->search(fn ($trait) => $trait->feature_id == $featureId);
            }
            if ($index === false) {
                $feature = Feature::find($featureId);
                if ($feature->species_id && $feature->species_id != $request->species_id) {
                    throw new \Exception('The trait '.$feature->name.' is for a different species.');
                }
                MustangFeature::create(['mustang_image_id' => $request->id, 'feature_id' => $featureId, 'data' => $info, 'mustang_type' => 'Update']);
                $added[] = e($feature->name.($info ? ' ('.$info.')' : ''));
                continue;
            }
            $trait = $left->pull($index);
            if ((string) $trait->data !== (string) $info) {
                $changed[] = 'the extra info on '.e($trait->feature?->name).' to '.e($info ?? 'none');
                $trait->update(['data' => $info]);
            }
        }
        foreach ($left as $trait) {
            $removed[] = e($trait->feature?->name ?? 'a deleted trait');
            $trait->delete();
        }
        $after = $this->genoTraits($request)->map(fn ($trait) => $trait->feature?->name.($trait->data ? ' ('.$trait->data.')' : ''))->implode(', ');
        if ($before !== $after) {
            $old['traits'] = $before;
            $new['traits'] = $after;
        }

        $list = fn ($items) => collect($items)->join(', ', ' and ');
        $traits = fn ($items) => (count($items) == 1 ? 'the trait ' : 'the traits ').$list($items);
        $summary = array_filter([
            $changed ? 'changed '.$list($changed) : null,
            $added ? 'added '.$traits($added) : null,
            $removed ? 'removed '.$traits($removed) : null,
        ]);
        if (!$summary) {
            return null;
        }

        // The details and traits were just changed, so they have to be read again when the mustang is made
        $mustang->save();
        $mustang->unsetRelation('image');
        (new MustangManager)->createLog($user->id, null, null, null, $mustang->id, 'Mustang Updated', 'Edited during approval', 'mustang', true, $old, $new);

        return implode(', ', $summary);
    }

    /**
     * Uses up the items and currency attached to a request as it's approved. Currency was taken when it was attached,
     * so this only logs it.
     *
     * @param MustangDesignUpdate $request
     * @param User                $user    the staff member approving it
     */
    private function consumeAddons($request, $user) {
        $type = $request->isRegistration ? 'Mustang Registered' : ($request->mustang->is_geno ? 'Geno Design Approved' : 'Mustang Design Updated');
        $what = $request->isRegistration ? 'registration' : ($request->mustang->is_geno ? 'Geno design approval' : 'mustang design update');
        // Remove any added items/currency
        // Currency has already been removed, so no action required
        // However logs need to be added for each of these
        $requestData = $request->data;
        $inventoryManager = new InventoryManager;
        if (isset($requestData['user']) && isset($requestData['user']['user_items'])) {
            $stacks = $requestData['user']['user_items'];
            foreach ($requestData['user']['user_items'] as $userItemId=> $quantity) {
                $userItemRow = UserItem::find($userItemId);
                if (!$userItemRow) {
                    throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                }
                if ($userItemRow->update_count < $quantity) {
                    throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                }
                $userItemRow->update_count -= $quantity;
                $userItemRow->save();
            }

            $staff = $user;
            foreach ($stacks as $stackId=> $quantity) {
                $stack = UserItem::find($stackId);
                $user = User::find($request->user_id);
                if (!$inventoryManager->debitStack($user, $type, ['data' => 'Item used in '.$what.' (<a href="'.$request->url.'">#'.$request->id.'</a>)'], $stack, $quantity)) {
                    throw new \Exception('Failed to create log for item stack.');
                }
            }
            $user = $staff;
        }
        $currencyManager = new CurrencyManager;
        if (isset($requestData['user']['currencies']) && $requestData['user']['currencies']) {
            foreach ($requestData['user']['currencies'] as $currencyId=> $quantity) {
                $currency = Currency::find($currencyId);
                if (!$currencyManager->createLog(
                    $request->user_id,
                    'User',
                    null,
                    null,
                    $type,
                    'Used in '.$what.' (<a href="'.$request->url.'">#'.$request->id.'</a>)',
                    $currencyId,
                    $quantity
                )) {
                    throw new \Exception('Failed to create log for user currency.');
                }
            }
        }
        if (isset($requestData['mustang']['currencies']) && $requestData['mustang']['currencies']) {
            foreach ($requestData['mustang']['currencies'] as $currencyId=> $quantity) {
                $currency = Currency::find($currencyId);
                if (!$currencyManager->createLog(
                    $request->mustang_id,
                    'Mustang',
                    null,
                    null,
                    $type,
                    'Used in '.$what.' (<a href="'.$request->url.'">#'.$request->id.'</a>)',
                    $currencyId,
                    $quantity
                )) {
                    throw new \Exception('Failed to create log for mustang currency.');
                }
            }
        }
    }

    /**
     * Takes the registration fee as a request is submitted, and records it on the request.
     *
     * @param MustangDesignUpdate $request
     */
    private function chargeFee($request) {
        [$currency, $amount] = $request->mustang->registrationFee;
        if ($amount <= 0) {
            return;
        }
        if (!$currency) {
            throw new \Exception('The registration fee isn\'t set up properly. Please contact staff.');
        }
        if (!(new CurrencyManager)->debitCurrency($request->user, null, 'Registration Fee', 'Fee for <a href="'.$request->url.'">registration #'.$request->id.'</a>', $currency, $amount)) {
            throw new \Exception('You need '.strip_tags($currency->display($amount)).' to submit this registration.');
        }
        $request->fee_currency_id = $currency->id;
        $request->fee_amount = $amount;
    }

    /**
     * Checks that a Registered Title is free: no other mustang has it, and no other registration waiting for staff asks for it.
     *
     * @param string              $title
     * @param MustangDesignUpdate $request
     */
    private function checkTitle($title, $request) {
        if (Mustang::where('registered_name', $title)->where('id', '!=', $request->mustang_id)->exists()) {
            throw new \Exception('Another mustang already has the title '.e($title).'. Please choose another.');
        }
        if (MustangDesignUpdate::where('update_type', 'Mustang')->where('status', 'Pending')->where('id', '!=', $request->id)->where('registered_name', $title)->exists()) {
            throw new \Exception('Another registration waiting for approval has asked for the title '.e($title).'. Please choose another.');
        }
    }
}
