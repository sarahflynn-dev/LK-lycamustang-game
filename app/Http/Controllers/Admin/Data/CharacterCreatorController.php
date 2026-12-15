<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\CharacterCreator\CharacterCreator;
use App\Models\CharacterCreator\Layer;
use App\Models\CharacterCreator\LayerGroup;
use App\Models\CharacterCreator\LayerOption;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Services\CharacterCreatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CharacterCreatorController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Character Creator Controller (Character Creator extension)
    |--------------------------------------------------------------------------
    |
    | Handles editing creators, layer groups, layer options and layers.
    |
    */

    /**********************************************************************************************

        CREATORS

    **********************************************************************************************/

    /**
     * Shows the creator index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.creators.index', [
            'creators' => CharacterCreator::withCount('layerGroups')->orderBy('sort', 'DESC')->get(),
        ]);
    }

    /**
     * Shows the create creator page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateCreator() {
        return $this->creatorForm(new CharacterCreator(['allow_character_creation' => 1]));
    }

    /**
     * Shows the edit creator page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditCreator($id) {
        return $this->creatorForm(CharacterCreator::findOrFail($id));
    }

    /**
     * Creates or edits a creator.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditCreator(Request $request, CharacterCreatorService $service, $id = null) {
        $request->validate(CharacterCreator::$rules);
        $creator = $id ? CharacterCreator::findOrFail($id) : null;
        $data = $request->only(['name', 'description', 'cost', 'currency_id', 'item_id', 'artist_credit', 'is_visible', 'allow_character_creation', 'image', 'remove_image']);

        if ($saved = $service->saveCreator($creator, $data, Auth::user())) {
            flash('Character creator '.($id ? 'updated' : 'created').' successfully.')->success();

            return redirect()->to('admin/data/creators/edit/'.$saved->id);
        }

        return $this->flashErrors($service);
    }

    /**
     * Gets the delete creator modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteCreator($id) {
        $creator = CharacterCreator::find($id);

        return view('admin.creators._delete', [
            'thing'  => $creator ? 'character creator <strong>'.e($creator->name).'</strong>, with all its layer groups, options and layers. Pictures members already made with it stay' : null,
            'url'    => 'admin/data/creators/delete/'.$id,
            'button' => 'Delete Creator',
        ]);
    }

    /**
     * Deletes a creator.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteCreator(CharacterCreatorService $service, $id) {
        if ($service->deleteCreator(CharacterCreator::findOrFail($id), Auth::user())) {
            flash('Character creator deleted successfully.')->success();

            return redirect()->to('admin/data/creators');
        }

        return $this->flashErrors($service);
    }

    /**
     * Sorts creators.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortCreators(Request $request, CharacterCreatorService $service) {
        $service->sortCreators($request->get('sort'));
        flash('Order updated successfully.')->success();

        return redirect()->back();
    }

    /**********************************************************************************************

        LAYER GROUPS

    **********************************************************************************************/

    /**
     * Shows the create layer group page.
     *
     * @param int $creatorId
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateGroup($creatorId) {
        $creator = CharacterCreator::findOrFail($creatorId);

        return view('admin.creators.create_edit_layer_group', ['creator' => $creator, 'group' => new LayerGroup]);
    }

    /**
     * Shows the edit layer group page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditGroup($id) {
        $group = LayerGroup::with('creator')->findOrFail($id);

        return view('admin.creators.create_edit_layer_group', ['creator' => $group->creator, 'group' => $group]);
    }

    /**
     * Creates a layer group.
     *
     * @param int $creatorId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateGroup(Request $request, CharacterCreatorService $service, $creatorId) {
        return $this->postCreateEditGroup($request, $service, $creatorId, null);
    }

    /**
     * Edits a group.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditGroup(Request $request, CharacterCreatorService $service, $id) {
        return $this->postCreateEditGroup($request, $service, null, $id);
    }

    /**
     * Gets the delete layer group modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteGroup($id) {
        $group = LayerGroup::find($id);

        return view('admin.creators._delete', [
            'thing'  => $group ? 'layer group <strong>'.e($group->name).'</strong>, with all its options and layers' : null,
            'url'    => 'admin/data/creators/layergroup/delete/'.$id,
            'button' => 'Delete Layer Group',
        ]);
    }

    /**
     * Deletes a layer group.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteGroup(CharacterCreatorService $service, $id) {
        $group = LayerGroup::findOrFail($id);
        if ($service->deleteGroup($group)) {
            flash('Layer group deleted successfully.')->success();

            return redirect()->to('admin/data/creators/edit/'.$group->character_creator_id);
        }

        return $this->flashErrors($service);
    }

    /**
     * Sorts a creator's layer groups.
     *
     * @param int $creatorId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortGroups(Request $request, CharacterCreatorService $service, $creatorId) {
        $service->sortGroups(CharacterCreator::findOrFail($creatorId), $request->get('sort'));
        flash('Layer group order updated successfully.')->success();

        return redirect()->back();
    }

    /**********************************************************************************************

        LAYER OPTIONS

    **********************************************************************************************/

    /**
     * Shows the create layer option page.
     *
     * @param int $groupId
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateOption($groupId) {
        $group = LayerGroup::with('creator')->findOrFail($groupId);

        return view('admin.creators.create_edit_layer_option', ['creator' => $group->creator, 'group' => $group, 'option' => new LayerOption]);
    }

    /**
     * Shows the edit layer option page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditOption($id) {
        $option = LayerOption::with('layerGroup.creator')->findOrFail($id);

        return view('admin.creators.create_edit_layer_option', ['creator' => $option->layerGroup->creator, 'group' => $option->layerGroup, 'option' => $option]);
    }

    /**
     * Creates a layer option.
     *
     * @param int $groupId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateOption(Request $request, CharacterCreatorService $service, $groupId) {
        return $this->postCreateEditOption($request, $service, $groupId, null);
    }

    /**
     * Edits a option.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditOption(Request $request, CharacterCreatorService $service, $id) {
        return $this->postCreateEditOption($request, $service, null, $id);
    }

    /**
     * Gets the delete layer option modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteOption($id) {
        $option = LayerOption::find($id);

        return view('admin.creators._delete', [
            'thing'  => $option ? 'layer option <strong>'.e($option->name).'</strong>, with all its layers' : null,
            'url'    => 'admin/data/creators/layeroption/delete/'.$id,
            'button' => 'Delete Layer Option',
        ]);
    }

    /**
     * Deletes a layer option.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteOption(CharacterCreatorService $service, $id) {
        $option = LayerOption::findOrFail($id);
        if ($service->deleteOption($option)) {
            flash('Layer option deleted successfully.')->success();

            return redirect()->to('admin/data/creators/layergroup/edit/'.$option->layer_group_id);
        }

        return $this->flashErrors($service);
    }

    /**
     * Sorts a group's options.
     *
     * @param int $groupId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortOptions(Request $request, CharacterCreatorService $service, $groupId) {
        $service->sortOptions(LayerGroup::findOrFail($groupId), $request->get('sort'));
        flash('Option order updated successfully.')->success();

        return redirect()->back();
    }

    /**********************************************************************************************

        LAYERS

    **********************************************************************************************/

    /**
     * Gets the create layer modal.
     *
     * @param int $optionId
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateLayer($optionId) {
        return view('admin.creators._create_edit_layer', ['option' => LayerOption::findOrFail($optionId), 'layer' => new Layer(['type' => 'color'])]);
    }

    /**
     * Gets the edit layer modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditLayer($id) {
        $layer = Layer::with('layerOption')->findOrFail($id);

        return view('admin.creators._create_edit_layer', ['option' => $layer->layerOption, 'layer' => $layer]);
    }

    /**
     * Creates a layer.
     *
     * @param int $optionId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateLayer(Request $request, CharacterCreatorService $service, $optionId) {
        return $this->postCreateEditLayer($request, $service, $optionId, null);
    }

    /**
     * Edits a layer.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditLayer(Request $request, CharacterCreatorService $service, $id) {
        return $this->postCreateEditLayer($request, $service, null, $id);
    }

    /**
     * Sorts an option's layers.
     *
     * @param int $optionId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortLayers(Request $request, CharacterCreatorService $service, $optionId) {
        $service->sortLayers(LayerOption::findOrFail($optionId), $request->get('sort'));
        flash('Layer order updated successfully.')->success();

        return redirect()->back();
    }

    /**
     * Creates or edits a group.
     *
     * @param int|null $creatorId
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postCreateEditGroup(Request $request, CharacterCreatorService $service, $creatorId, $id) {
        $request->validate(LayerGroup::$rules);
        $group = $id ? LayerGroup::findOrFail($id) : null;
        $creator = $group ? $group->creator : CharacterCreator::findOrFail($creatorId);

        if ($saved = $service->saveGroup($group, $creator, $request->only(['name', 'description', 'is_mandatory']))) {
            flash('Layer group '.($id ? 'updated' : 'created').' successfully.')->success();

            return redirect()->to($saved->editUrl);
        }

        return $this->flashErrors($service);
    }

    /**
     * Creates or edits a option.
     *
     * @param int|null $groupId
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postCreateEditOption(Request $request, CharacterCreatorService $service, $groupId, $id) {
        $request->validate(LayerOption::$rules);
        $option = $id ? LayerOption::findOrFail($id) : null;
        $group = $option ? $option->layerGroup : LayerGroup::findOrFail($groupId);

        if ($saved = $service->saveOption($option, $group, $request->only(['name', 'description']))) {
            flash('Layer option '.($id ? 'updated' : 'created').' successfully.')->success();

            return redirect()->to($saved->editUrl);
        }

        return $this->flashErrors($service);
    }

    /**
     * Creates or edits a layer.
     *
     * @param int|null $optionId
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postCreateEditLayer(Request $request, CharacterCreatorService $service, $optionId, $id) {
        $request->validate(Layer::$rules);
        $layer = $id ? Layer::findOrFail($id) : null;
        $option = $layer ? $layer->layerOption : LayerOption::findOrFail($optionId);

        if ($layer && $request->get('delete')) {
            $ok = $service->deleteLayer($layer);
        } else {
            $ok = $service->saveLayer($layer, $option, $request->only(['name', 'type', 'image']));
        }
        if ($ok) {
            flash('Layer '.($layer ? ($request->get('delete') ? 'deleted' : 'updated') : 'added').' successfully.')->success();

            return redirect()->to($option->editUrl);
        }

        return $this->flashErrors($service);
    }

    /**********************************************************************************************

        HELPERS

    **********************************************************************************************/

    /**
     * The creator form.
     *
     * @param CharacterCreator $creator
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    private function creatorForm($creator) {
        return view('admin.creators.create_edit_creator', [
            'creator'    => $creator,
            'currencies' => ['' => 'None'] + Currency::where('is_user_owned', 1)->orderBy('name')->pluck('name', 'id')->all(),
            'items'      => ['' => 'None'] + Item::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * Flashes the service's errors and goes back.
     *
     * @param \App\Services\Service $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function flashErrors($service) {
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
