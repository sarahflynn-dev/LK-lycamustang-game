<?php

namespace App\Http\Controllers;

use App\Facades\Settings;
use App\Models\Character\Character;
use App\Models\Character\CharacterCategory;
use App\Services\CharacterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CharacterController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Character Controller
    |--------------------------------------------------------------------------
    |
    | Handles human characters. The public sees them as Handlers.
    |
    */

    /**
     * Shows the list of handlers.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getHandlers(Request $request) {
        $data = $request->validate([
            'name'     => 'nullable|string|max:100',
            'owner'    => 'nullable|string|max:100',
            'category' => 'nullable|integer',
            'sort'     => 'nullable|string',
        ]);
        $query = Character::visible(Auth::user())->with('user', 'category', 'background.stack.item')
            ->when($data['name'] ?? null, fn ($query, $name) => $query->where('name', 'LIKE', '%'.$name.'%'))
            ->when($data['owner'] ?? null, fn ($query, $name) => $query->whereRelation('user', 'name', 'LIKE', '%'.$name.'%'))
            ->when($data['category'] ?? null, fn ($query, $id) => $query->where('character_category_id', $id));

        switch ($data['sort'] ?? null) {
            case 'alpha':
                $query->orderBy('name');
                break;
            case 'oldest':
                $query->orderBy('id');
                break;
            default:
                $query->orderByDesc('id');
        }
        $categories = CharacterCategory::visible(Auth::user())->get();

        return view('characters.handlers', [
            'characters' => $query->paginate(24)->appends($request->query()),
            'categories' => $categories,
            'category'   => $categories->firstWhere('id', $data['category'] ?? null),
        ]);
    }

    /**
     * Shows a handler's page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getHandler($id) {
        return view('characters.handler', [
            'character' => Character::visible(Auth::user())->findOrFail($id),
        ]);
    }

    /**
     * Shows the user's own characters.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('characters.index', [
            'characters' => Character::where('user_id', Auth::user()->id)->with('category', 'background.stack.item')->orderByDesc('sort')->orderByDesc('id')->get(),
            'isOpen'     => Settings::get('is_characters_open'),
            'limit'      => Settings::get('character_limit'),
        ]);
    }

    /**
     * Changes the order of the user's characters.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSort(Request $request, CharacterService $service) {
        $service->sortCharacters($request->validate(['sort' => 'required|string'])['sort'], Auth::user());
        flash('Characters sorted successfully.')->success();

        return redirect()->to('characters');
    }

    /**
     * Shows the form for creating or editing a character.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable|\Illuminate\Http\RedirectResponse
     */
    public function getCreateEdit($id = null) {
        $character = $id ? $this->findEditable($id) : new Character;
        if (!$id && !Settings::get('is_characters_open')) {
            flash('New characters are closed at the moment.')->error();

            return redirect()->to('characters');
        }
        $categories = CharacterCategory::visible(Auth::user())->get();
        // Keep showing a category that was hidden after the character joined it
        if ($character->category && !$categories->contains($character->category)) {
            $categories->push($character->category);
        }

        return view('characters.create_edit', [
            'character'  => $character,
            'categories' => ['' => 'None'] + $categories->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * Creates or edits a character.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEdit(Request $request, CharacterService $service, $id = null) {
        $editing = $id ? $this->findEditable($id) : null;
        $data = $request->validate([
            'name'                  => 'required|string|max:100',
            'age'                   => 'nullable|string|max:50',
            'height'                => 'nullable|string|max:50',
            'misc'                  => 'nullable|string|max:100',
            'character_category_id' => 'nullable|integer',
            'artist'                => 'required|string|max:100',
            'description'           => 'nullable|string|max:20000',
            'image'                 => 'nullable|mimes:jpeg,jpg,gif,png,webp|max:4096',
            'is_visible'            => 'nullable',
            'is_public'             => 'nullable',
        ], [
            'artist.required' => 'Please credit the artist. If you made the picture, enter your own name.',
        ]);

        $character = $editing ? $service->updateCharacter($editing, $data, Auth::user()) : $service->createCharacter($data, Auth::user());
        if ($character) {
            flash('Character '.($id ? 'updated' : 'created').' successfully.')->success();

            return redirect()->to($character->url);
        }

        return $this->backWithErrors($service);
    }

    /**
     * Deletes a character.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(CharacterService $service, $id) {
        $character = $this->findEditable($id);
        if ($service->deleteCharacter($character, Auth::user())) {
            flash('Character deleted successfully.')->success();

            return redirect()->to($character->user_id == Auth::user()->id ? 'characters' : 'handlers');
        }

        return $this->backWithErrors($service);
    }

    /**
     * Finds a character the user may edit.
     *
     * @param int $id
     *
     * @return Character
     */
    private function findEditable($id) {
        $character = Character::find($id);
        abort_unless($character && $character->canEdit(Auth::user()), 404);

        return $character;
    }

    /**
     * Returns to the form with the service's errors.
     *
     * @param CharacterService $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function backWithErrors($service) {
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
