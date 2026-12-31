<?php

namespace App\Services;

use App\Models\Mustang\Mustang;
use App\Models\Sales\Sales;
use App\Models\Sales\SalesMustang;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;
use Validator;

class SalesService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Sales Service
    |--------------------------------------------------------------------------
    |
    | Handles the creation and editing of Sales posts.
    |
    */

    /**
     * Creates a Sales post.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool|Sales
     */
    public function createSales($data, $user) {
        DB::beginTransaction();

        try {
            $data['parsed_text'] = parse($data['text']);
            $data['user_id'] = $user->id;
            $data['seller_id'] = $user->id;
            $data = $this->processSeller($data, $user);
            if (!isset($data['is_visible'])) {
                $data['is_visible'] = 0;
            }
            if (!isset($data['is_open'])) {
                $data['is_open'] = 0;
            }

            $sales = Sales::create($data);

            // The mustang identification comes in both the slug field and as mustang IDs
            // First, check if the mustangs are accessible to begin with.
            if (isset($data['slug'])) {
                $mustangs = Mustang::geno(0)->whereIn('slug', $data['slug'])->get();
                if (count($mustangs) != count($data['slug'])) {
                    throw new \Exception('One or more of the selected mustangs do not exist.');
                }
            } else {
                $mustangs = [];
            }

            // Process entered mustang data
            if (isset($data['slug'])) {
                $this->processMustangs($sales, $data);
            }

            if ($sales->is_visible) {
                $this->alertUsers();
            }

            return $this->commitReturn($sales);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a Sales post.
     *
     * @param array $data
     * @param User  $user
     * @param mixed $sales
     *
     * @return bool|Sales
     */
    public function updateSales($sales, $data, $user) {
        DB::beginTransaction();

        try {
            $data['parsed_text'] = parse($data['text']);
            $data['user_id'] = $user->id;
            $data = $this->processSeller($data, $sales->seller);
            if (!isset($data['is_visible'])) {
                $data['is_visible'] = 0;
            }
            if (!isset($data['is_open'])) {
                $data['is_open'] = 0;
            }

            if (isset($data['bump']) && $data['is_visible'] == 1 && $data['bump'] == 1) {
                $this->alertUsers();
            }

            // The mustang identification comes in both the slug field and as mustang IDs
            // First, check if the mustangs are accessible to begin with.
            if (isset($data['slug'])) {
                $mustangs = Mustang::geno(0)->whereIn('slug', $data['slug'])->get();
                if (count($mustangs) != count($data['slug'])) {
                    throw new \Exception('One or more of the selected mustangs do not exist.');
                }
            } else {
                $mustangs = [];
            }

            // Remove existing attached mustangs, then process entered mustang data
            $sales->mustangs()->delete();
            if (isset($data['slug'])) {
                $this->processMustangs($sales, $data);
            }

            $sales->update($data);

            return $this->commitReturn($sales);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a Sales post.
     *
     * @param mixed $sales
     *
     * @return bool
     */
    public function deleteSales($sales) {
        DB::beginTransaction();

        try {
            // Remove the post's mustang entries too, so those mustangs no longer count as listed for sale
            SalesMustang::where('sales_id', $sales->id)->delete();
            $sales->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates queued Sales posts to be visible and alert users when
     * they should be posted.
     *
     * @return bool
     */
    public function updateQueue() {
        $count = Sales::shouldBeVisible()->count();
        if ($count) {
            DB::beginTransaction();

            try {
                Sales::shouldBeVisible()->update(['is_visible' => 1]);
                $this->alertUsers();

                return $this->commitReturn(true);
            } catch (\Exception $e) {
                $this->setError('error', $e->getMessage());
            }

            return $this->rollbackReturn(false);
        }
    }

    /**
     * Checks and tidies the seller's link and payment details.
     *
     * @param array     $data
     * @param User|null $seller
     *
     * @return array
     */
    private function processSeller($data, $seller) {
        // Links are often pasted without the start
        $link = preg_replace('/^(http:\/\/)?(?!https:\/\/)/i', 'https://', trim($data['seller_link'] ?? ''));
        if (!preg_match('/^https:\/\/(www\.)?(ko-fi\.com|toyhou\.se)\/[^\s\/?#]+\S*$/i', $link)) {
            throw new \Exception('Enter a link to the seller\'s page on Ko-fi (ko-fi.com) or Toyhouse (toyhou.se).');
        }
        $data['seller_link'] = $link;

        $platform = trim($data['payment_platform'] ?? '') ?: null;
        $tag = trim($data['payment_tag'] ?? '') ?: null;
        $data['pm_seller'] = !empty($data['pm_seller']) ? 1 : 0;

        if ($tag) {
            if (!$platform) {
                throw new \Exception('Enter the platform that the payment tag is for.');
            }
            if (!filter_var($tag, FILTER_VALIDATE_EMAIL) && !preg_match('/^[$@][A-Za-z0-9._-]+$/', $tag)) {
                // A link, with or without its start
                $tag = preg_replace('/^(http:\/\/)?(?!https:\/\/)/i', 'https://', $tag);
                if (!preg_match('/^https:\/\/[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+\/\S+$/i', $tag) || !filter_var($tag, FILTER_VALIDATE_URL)) {
                    throw new \Exception('The payment tag has to be a $username, an @username, an email address or an invoice link.');
                }
            }
        } elseif ($platform && !$data['pm_seller']) {
            throw new \Exception('Enter a payment tag for '.$platform.', or turn on PM Seller.');
        }
        if (strlen($link) > 191 || strlen($tag ?? '') > 191) {
            throw new \Exception('That link is too long. It can be up to 191 characters.');
        }

        if ($data['pm_seller'] && !$seller?->aliases()->visible()->exists()) {
            throw new \Exception('PM Seller needs the seller to have an account linked to their profile that isn\'t hidden, so buyers can message them.');
        }

        $data['payment_platform'] = $platform;
        $data['payment_tag'] = $tag;

        return $data;
    }

    /**
     * Processes sales data entered for mustangs.
     *
     * @param App\Models\Sales\Sales $sales
     * @param array                  $data
     *
     * @return bool
     */
    private function processMustangs($sales, $data) {
        foreach ($data['slug'] as $key=> $slug) {
            $mustang = Mustang::geno(0)->where('slug', $slug)->first();

            // Assemble data
            $charData[$key] = [];
            $charData[$key]['type'] = $data['sale_type'][$key];
            switch ($charData[$key]['type']) {
                case 'flatsale':
                    $charData[$key]['price'] = $data['price'][$key];
                    break;
                case 'auction':
                    $charData[$key]['starting_bid'] = $data['starting_bid'][$key];
                    $charData[$key]['min_increment'] = $data['min_increment'][$key];
                    if (isset($data['autobuy'][$key])) {
                        $charData[$key]['autobuy'] = $data['autobuy'][$key];
                    }
                    if (isset($data['end_point'][$key])) {
                        $charData[$key]['end_point'] = $data['end_point'][$key];
                    }
                    break;
                case 'ota':
                    if (isset($data['autobuy'][$key])) {
                        $charData[$key]['autobuy'] = $data['autobuy'][$key];
                    }
                    if (isset($data['end_point'][$key])) {
                        $charData[$key]['end_point'] = $data['end_point'][$key];
                    }
                    if (isset($data['minimum'][$key])) {
                        $charData[$key]['minimum'] = $data['minimum'][$key];
                    }
                    break;
                case 'xta':
                    if (isset($data['autobuy'][$key])) {
                        $charData[$key]['autobuy'] = $data['autobuy'][$key];
                    }
                    if (isset($data['end_point'][$key])) {
                        $charData[$key]['end_point'] = $data['end_point'][$key];
                    }
                    if (isset($data['minimum'][$key])) {
                        $charData[$key]['minimum'] = $data['minimum'][$key];
                    }
                    break;
                case 'flaffle':
                    $charData[$key]['price'] = $data['price'][$key];
                    break;
                case 'pwyw':
                    if (isset($data['minimum'][$key])) {
                        $charData[$key]['minimum'] = $data['minimum'][$key];
                    }
                    break;
            }

            // Validate data
            $validator = Validator::make($charData[$key], SalesMustang::$rules);
            if ($validator->fails()) {
                throw new \Exception($validator->errors()->first());
            }

            // Record data/attach the mustang to the sales post
            SalesMustang::create([
                'mustang_id'   => $mustang->id,
                'image_id'     => $data['image_id'][$key] ?? $mustang->image->id,
                'sales_id'     => $sales->id,
                'type'         => $charData[$key]['type'],
                'data'         => json_encode($charData[$key]),
                'description'  => $data['description'][$key] ?? null,
                'link'         => $data['link'][$key] ?? null,
                'is_open'      => $data['mustang_is_open'][$mustang->slug] ?? ($data['new_entry'][$key] ? 1 : 0),
            ]);
        }
    }

    /**
     * Updates the unread Sales flag for all users so that
     * the new Sales notification is displayed.
     *
     * @return bool
     */
    private function alertUsers() {
        User::query()->update(['is_sales_unread' => 1]);

        return true;
    }
}
