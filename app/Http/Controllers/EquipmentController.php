<?php

namespace App\Http\Controllers;

use App\Models\Character\Character;
use App\Models\Equipment;
use App\Services\EquipmentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EquipmentController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Equipment Controller
    |--------------------------------------------------------------------------
    |
    | Handles changing tack and apparel from a mustang's or character's page.
    | Equipping from the inventory goes through App\Services\Item\TackService.
    |
    */

    /**
     * Equips an item.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEquip(Request $request, EquipmentManager $service, $type, $id) {
        $itemId = $request->validate(['item_id' => 'required|integer'], ['item_id.required' => 'Please choose something to equip.'])['item_id'];

        return $this->respond($service, $service->equipItem(Equipment::findWearer($type, $id), $itemId, Auth::user()), 'Equipped successfully.');
    }

    /**
     * Puts a background behind a mustang or character.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postBackground(Request $request, EquipmentManager $service, $type, $id) {
        $itemId = $request->validate(['item_id' => 'required|integer'], ['item_id.required' => 'Please choose a background.'])['item_id'];

        return $this->respond($service, $service->applyBackgroundItem(Equipment::findWearer($type, $id), $itemId, Auth::user()), 'Background applied.');
    }

    /**
     * Changes the order of what a mustang or character is wearing.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSort(Request $request, EquipmentManager $service, $type, $id) {
        $order = $request->validate(['sort' => 'required|string'])['sort'];

        return $this->respond($service, $service->sort(Equipment::findWearer($type, $id), $order, Auth::user()), 'Order saved successfully.');
    }

    /**
     * Buys a character's next apparel slot.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postBuySlot(Request $request, EquipmentManager $service, $id) {
        $price = $request->validate(['price' => 'required|integer|min:0'])['price'];

        return $this->respond($service, $service->buySlot(Character::find($id), $price, Auth::user()), 'Apparel slot bought.');
    }

    /**
     * Removes a piece of equipment.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRemove(EquipmentManager $service, $id) {
        $equipment = Equipment::find($id);
        // Already gone, such as after a second click
        if (!$equipment) {
            return redirect()->back();
        }

        return $this->respond($service, $service->unequip($equipment, Auth::user()), 'Removed successfully.');
    }

    /**
     * Goes to the mustang or character when one of the addresses above is opened as a page.
     *
     * @param string     $type mustang or character, or the equipment's id when removing it
     * @param int|string $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function getReturn($type, $id = null) {
        $wearer = $id ? Equipment::findWearer($type, $id) : Equipment::find($type)?->wearer;
        flash('That didn\'t go through. Please check what\'s equipped, and try again if something is missing.')->warning();

        return redirect()->to($wearer ? $wearer->url : 'inventory');
    }

    /**
     * Returns to the page with a message.
     *
     * @param EquipmentManager $service
     * @param bool             $success
     * @param string           $message
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function respond($service, $success, $message) {
        if ($success) {
            flash($message)->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
