<?php

namespace App\Http\Controllers\Admin\Mustangs;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Feature\Feature;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangCategory;
use App\Models\Mustang\MustangImage;
use App\Models\Mustang\MustangLineage;
use App\Models\Mustang\MustangTransfer;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\Trade;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Services\MustangManager;
use App\Services\TradeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class MustangController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Mustang Controller
    |--------------------------------------------------------------------------
    |
    | Handles admin creation/editing of mustangs and Genos.
    |
    */

    /**
     * Gets the next number for a mustang in a category.
     *
     * @param App\Services\MustangManager $service
     *
     * @return string
     */
    public function getPullNumber(Request $request, MustangManager $service) {
        return $service->pullNumber($request->get('category'));
    }

    /**
     * Shows the create mustang page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateMustang() {
        return view('admin.masterlist.create_mustang', [
            'categories'   => MustangCategory::orderBy('sort')->get(),
            'userOptions'  => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'rarities'     => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'    => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'     => ['0' => 'Pick a Species First'],
            'features'     => Feature::getDropdownItems(1),
            'ancestors'    => MustangLineage::ancestorOptions(),
            'isGeno'       => false,
        ]);
    }

    /**
     * Shows the create Geno page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateGeno() {
        return view('admin.masterlist.create_mustang', [
            'userOptions'  => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'rarities'     => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'    => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'     => ['0' => 'Pick a Species First'],
            'features'     => Feature::getDropdownItems(1),
            'ancestors'    => MustangLineage::ancestorOptions(),
            'isGeno'       => true,
        ]);
    }

    /**
     * Shows the edit image subtype portion of the modal.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateMustangGenoSubtype(Request $request) {
        $species = $request->input('species');

        return view('admin.masterlist._create_mustang_subtype', [
            'subtypes'  => ['0' => 'Select Subtype'] + Subtype::where('species_id', '=', $species)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'isGeno'    => $request->input('geno'),
        ]);
    }

    /**
     * Creates a mustang.
     *
     * @param App\Services\MustangManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateMustang(Request $request, MustangManager $service) {
        $request->validate(Mustang::$createRules + Mustang::nameRules() + Mustang::heightRules() + LineageController::rules(), MustangImage::artSizeMessages());
        $data = $request->only([
            'name', 'registered_name', 'height',
            'user_id', 'owner_url', 'mustang_category_id', 'number', 'slug',
            'description', 'is_visible', 'is_giftable', 'is_tradeable', 'is_sellable',
            'sale_value', 'transferrable_at',
            'designer_id', 'designer_url',
            'artist_id', 'artist_url',
            'species_id', 'subtype_id', 'rarity_id', 'feature_id', 'feature_data',
            'image', 'image_description',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            'lineage', 'lineage_autofill',
        ]);
        if ($mustang = $service->createMustang($data, Auth::user())) {
            flash('Mustang created successfully.')->success();

            return redirect()->to($mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Creates a Geno.
     *
     * @param App\Services\MustangManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateGeno(Request $request, MustangManager $service) {
        $request->validate(Mustang::$genoRules + LineageController::rules(), MustangImage::artSizeMessages());
        $data = $request->only([
            'user_id', 'owner_url', 'name',
            'description', 'is_visible', 'is_giftable', 'is_tradeable', 'is_sellable',
            'sale_value', 'transferrable_at',
            'designer_id', 'designer_url',
            'artist_id', 'artist_url',
            'species_id', 'subtype_id', 'rarity_id', 'feature_id', 'feature_data',
            'image',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            'lineage', 'lineage_autofill',
        ]);
        if ($mustang = $service->createMustang($data, Auth::user(), true)) {
            flash('Geno created successfully.')->success();

            return redirect()->to($mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Shows the full Edit Mustang page, laid out like Create Mustang.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustang($slug) {
        return $this->editPage(Mustang::where('is_geno', 0)->where('slug', $slug)->firstOrFail());
    }

    /**
     * Shows the full Edit Geno page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditGeno($id) {
        return $this->editPage(Mustang::where('is_geno', 1)->where('id', $id)->firstOrFail());
    }

    /**
     * Saves the full Edit Mustang page.
     *
     * @param string $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditMustang(Request $request, MustangManager $service, $slug) {
        $mustang = Mustang::where('is_geno', 0)->where('slug', $slug)->firstOrFail();
        $request->validate(Mustang::$updateRules + Mustang::nameRules($mustang->id) + Mustang::heightRules() + LineageController::rules());

        return $this->saveEditPage($request, $service, $mustang);
    }

    /**
     * Saves the full Edit Geno page.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditGeno(Request $request, MustangManager $service, $id) {
        $mustang = Mustang::where('is_geno', 1)->where('id', $id)->firstOrFail();
        $request->validate(Arr::except(Mustang::$genoRules, ['image']) + LineageController::rules());

        return $this->saveEditPage($request, $service, $mustang);
    }

    /**
     * Shows the edit mustang stats modal.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustangStats($slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._edit_stats_modal', [
            'mustang'      => $this->mustang,
            'categories'   => MustangCategory::orderBy('sort')->pluck('name', 'id')->toArray(),
            'userOptions'  => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'number'       => format_masterlist_number($this->mustang->number, config('lorekeeper.settings.mustang_number_digits')),
            'isGeno'       => false,
        ]);
    }

    /**
     * Shows the edit Geno stats modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditGenoStats($id) {
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._edit_stats_modal', [
            'mustang'      => $this->mustang,
            'userOptions'  => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'isGeno'       => true,
        ]);
    }

    /**
     * Edits a mustang's stats.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditMustangStats(Request $request, MustangManager $service, $slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }
        $request->validate(Mustang::$updateRules + Mustang::nameRules($this->mustang->id));
        $data = $request->only([
            'name', 'registered_name',
            'mustang_category_id', 'number', 'slug',
            'is_giftable', 'is_tradeable', 'is_sellable', 'sale_value',
            'transferrable_at',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
        ]);
        if ($service->updateMustangStats($data, $this->mustang, Auth::user())) {
            flash('Mustang stats updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Edits a Geno's stats.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditGenoStats(Request $request, MustangManager $service, $id) {
        $request->validate(Mustang::$genoRules);
        $data = $request->only([
            'name',
            'is_giftable', 'is_tradeable', 'is_sellable', 'sale_value',
            'transferrable_at',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
        ]);
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->updateMustangStats($data, $this->mustang, Auth::user())) {
            flash('Mustang stats updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Shows the edit mustang description modal.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustangDescription($slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._edit_description_modal', [
            'mustang'    => $this->mustang,
            'isGeno'     => false,
        ]);
    }

    /**
     * Shows the edit Geno description modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditGenoDescription($id) {
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._edit_description_modal', [
            'mustang'    => $this->mustang,
            'isGeno'     => true,
        ]);
    }

    /**
     * Edits a mustang's description.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditMustangDescription(Request $request, MustangManager $service, $slug) {
        $data = $request->only([
            'description',
        ]);
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->updateMustangDescription($data, $this->mustang, Auth::user())) {
            flash('Mustang description updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Edits a Geno's description.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditGenoDescription(Request $request, MustangManager $service, $id) {
        $data = $request->only([
            'description',
        ]);
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->updateMustangDescription($data, $this->mustang, Auth::user())) {
            flash('Mustang description updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Edits a mustang's settings.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postMustangSettings(Request $request, MustangManager $service, $slug) {
        $data = $request->only([
            'is_visible',
        ]);
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->updateMustangSettings($data, $this->mustang, Auth::user())) {
            flash('Mustang settings updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Edits a Geno's settings.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGenoSettings(Request $request, MustangManager $service, $id) {
        $data = $request->only([
            'is_visible',
        ]);
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->updateMustangSettings($data, $this->mustang, Auth::user())) {
            flash('Mustang settings updated successfully.')->success();

            return redirect()->to($this->mustang->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Shows the delete mustang modal.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangDelete($slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._delete_mustang_modal', [
            'mustang'    => $this->mustang,
            'isGeno'     => false,
        ]);
    }

    /**
     * Shows the delete Geno modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getGenoDelete($id) {
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin._delete_mustang_modal', [
            'mustang'    => $this->mustang,
            'isGeno'     => true,
        ]);
    }

    /**
     * Deletes a mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postMustangDelete(Request $request, MustangManager $service, $slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        if ($service->deleteMustang($this->mustang, Auth::user())) {
            flash('Mustang deleted successfully.')->success();

            return redirect()->to('masterlist');
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Deletes a Geno.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGenoDelete(Request $request, MustangManager $service, $id) {
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }

        if ($service->deleteMustang($this->mustang, Auth::user())) {
            flash('Mustang deleted successfully.')->success();

            return redirect()->to('genos');
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Transfers a mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTransfer(Request $request, MustangManager $service, $slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        if ($service->adminTransfer($request->only(['recipient_id', 'recipient_url', 'cooldown', 'reason']), $this->mustang, Auth::user())) {
            flash('Mustang transferred successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Transfers a Geno.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGenoTransfer(Request $request, MustangManager $service, $id) {
        $this->mustang = Mustang::where('is_geno', 1)->where('id', $id)->first();
        if (!$this->mustang) {
            abort(404);
        }

        if ($service->adminTransfer($request->only(['recipient_id', 'recipient_url', 'cooldown', 'reason']), $this->mustang, Auth::user())) {
            flash('Mustang transferred successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the mustang transfer queue.
     *
     * @param string $type
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTransferQueue(Request $request, $type) {
        $transfers = MustangTransfer::query();
        $user = Auth::user();
        $data = $request->only(['sort']);
        if (isset($data['sort'])) {
            switch ($data['sort']) {
                case 'newest':
                    $transfers->sortNewest();
                    break;
                case 'oldest':
                    $transfers->sortOldest();
                    break;
            }
        } else {
            $transfers->sortOldest();
        }

        if ($type == 'completed') {
            $transfers->completed();
        } elseif ($type == 'incoming') {
            $transfers->active()->where('is_approved', 0);
        } else {
            abort(404);
        }

        $openTransfersQueue = Settings::get('open_transfers_queue');

        return view('admin.masterlist.mustang_transfers', [
            'transfers'          => $transfers->orderBy('id', 'DESC')->paginate(20),
            'transfersQueue'     => Settings::get('open_transfers_queue'),
            'openTransfersQueue' => $openTransfersQueue,
            'transferCount'      => $openTransfersQueue ? MustangTransfer::active()->where('is_approved', 0)->count() : 0,
            'tradeCount'         => $openTransfersQueue ? Trade::where('status', 'Pending')->count() : 0,
        ]);
    }

    /**
     * Shows the mustang transfer action modal.
     *
     * @param int    $id
     * @param string $action
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTransferModal($id, $action) {
        if ($action != 'approve' && $action != 'reject') {
            abort(404);
        }
        $transfer = MustangTransfer::where('id', $id)->active()->first();
        if (!$transfer) {
            abort(404);
        }

        return view('admin.masterlist._'.$action.'_modal', [
            'transfer' => $transfer,
            'cooldown' => Settings::get('transfer_cooldown'),
        ]);
    }

    /**
     * Acts on a transfer in the transfer queue.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTransferQueue(Request $request, MustangManager $service, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        $action = $request->get('action');

        if ($service->processTransferQueue($request->only(['action', 'cooldown', 'reason']) + ['transfer_id' => $id], Auth::user())) {
            if (strtolower($action) == 'approve') {
                flash('Transfer '.strtolower($action).'d.')->success();
            } else {
                flash('Transfer '.strtolower($action).'ed.')->success();
            }
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the mustang trade queue.
     *
     * @param string $type
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTradeQueue($type) {
        $trades = Trade::query();
        $user = Auth::user();

        if ($type == 'completed') {
            $trades->completed();
        } elseif ($type == 'incoming') {
            $trades->where('status', 'Pending');
        } else {
            abort(404);
        }

        $openTransfersQueue = Settings::get('open_transfers_queue');

        $stacks = [];
        foreach ($trades->get() as $trade) {
            foreach ($trade->data as $side=> $assets) {
                if (isset($assets['user_items'])) {
                    $user_items = UserItem::with('item')->find(array_keys($assets['user_items']));
                    $items = [];
                    foreach ($assets['user_items'] as $id=> $quantity) {
                        $user_item = $user_items->find($id);
                        $user_item['quantity'] = $quantity;
                        array_push($items, $user_item);
                    }
                    $items = collect($items)->groupBy('item_id');
                    $stacks[$trade->id][$side] = $items;
                }
            }
        }

        return view('admin.masterlist.mustang_trades', [
            'trades'             => $trades->orderBy('id', 'DESC')->paginate(20),
            'tradesQueue'        => Settings::get('open_transfers_queue'),
            'openTransfersQueue' => $openTransfersQueue,
            'transferCount'      => $openTransfersQueue ? MustangTransfer::active()->where('is_approved', 0)->count() : 0,
            'tradeCount'         => $openTransfersQueue ? Trade::where('status', 'Pending')->count() : 0,
            'stacks'             => $stacks,
        ]);
    }

    /**
     * Shows the mustang trade action modal.
     *
     * @param int    $id
     * @param string $action
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTradeModal($id, $action) {
        if ($action != 'approve' && $action != 'reject') {
            abort(404);
        }
        $trade = Trade::where('id', $id)->first();
        if (!$trade) {
            abort(404);
        }

        return view('admin.masterlist._'.$action.'_trade_modal', [
            'trade'    => $trade,
            'cooldown' => Settings::get('transfer_cooldown'),
        ]);
    }

    /**
     * Acts on a trade in the trade queue.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTradeQueue(Request $request, TradeManager $service, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        $action = strtolower($request->get('action'));
        if ($action == 'approve' && $service->approveTrade($request->only(['action', 'cooldowns']) + ['id' => $id], Auth::user())) {
            flash('Trade approved.')->success();
        } elseif ($action == 'reject' && $service->rejectTrade($request->only(['action', 'reason']) + ['id' => $id], Auth::user())) {
            flash('Trade rejected.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a list of all existing Genos.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getGenoIndex() {
        return view('admin.masterlist.geno_index', [
            'slots' => Mustang::geno(1)->orderBy('id', 'DESC')->paginate(30),
        ]);
    }

    /**
     * The Edit Mustang page for a mustang or Geno.
     *
     * @param Mustang $mustang
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    private function editPage($mustang) {
        $image = $mustang->image;

        return view('admin.masterlist.edit_mustang', [
            'mustang'      => $mustang,
            'image'        => $image,
            'isGeno'       => (bool) $mustang->is_geno,
            'categories'   => MustangCategory::orderBy('sort')->pluck('name', 'id')->toArray(),
            'number'       => format_masterlist_number($mustang->number, config('lorekeeper.settings.mustang_number_digits')),
            'userOptions'  => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'rarities'     => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'    => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'     => ['0' => 'Select Subtype'] + Subtype::where('species_id', $image?->species_id)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'features'     => Feature::getDropdownItems(1),
            'backgrounds'  => MustangImageController::backgroundOptions($mustang),
            'lineage'      => $mustang->lineage,
            'ancestors'    => MustangLineage::ancestorOptions($mustang->lineage, $mustang->id),
        ]);
    }

    /**
     * Saves the Edit Mustang page for a mustang or Geno.
     *
     * @param Mustang $mustang
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function saveEditPage(Request $request, MustangManager $service, $mustang) {
        $data = $request->only([
            'name', 'registered_name', 'height',
            'mustang_category_id', 'number', 'slug',
            'description', 'is_visible', 'is_giftable', 'is_tradeable', 'is_sellable',
            'sale_value', 'transferrable_at',
            'species_id', 'subtype_id', 'rarity_id', 'feature_id', 'feature_data', 'background_item_id',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            'lineage', 'lineage_autofill', 'lineage_update_descendants',
            'recipient_id', 'recipient_url', 'cooldown', 'reason',
        ]);
        if ($mustang->is_geno) {
            // A Geno keeps its number and code (bred Genos have one, e.g. L-004)
            unset($data['mustang_category_id'], $data['number'], $data['slug']);
        }

        if ($service->editMustang($data, $mustang, Auth::user())) {
            flash(($mustang->is_geno ? 'Geno' : 'Mustang').' saved.')->success();

            return redirect()->to($mustang->fresh()->url);
        }
        flash($service->errors()->first())->error();

        return redirect()->back()->withInput();
    }
}
