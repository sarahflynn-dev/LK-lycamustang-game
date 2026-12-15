<?php

namespace App\Http\Controllers;

use App\Models\Character\Character;
use App\Models\CharacterCreator\CharacterCreator;
use App\Models\CharacterCreator\CreatorResult;
use App\Services\CharacterCreatorManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CharacterCreatorController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Controller (Character Creator extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Handles the creators members play with, and the pictures they save.
    |
    */

    /**
     * Shows all creators.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('character_creator.index', [
            'creators' => CharacterCreator::visible(Auth::user())->orderBy('sort', 'DESC')->get(),
        ]);
    }

    /**
     * Shows a creator.
     *
     * @param int         $id
     * @param string|null $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreator($id, $slug = null) {
        $creator = CharacterCreator::visible(Auth::user())->with('currency', 'item')->findOrFail($id);

        return view('character_creator.creator', [
            'creator' => $creator,
            'groups'  => $creator->builderData,
        ]);
    }

    /**
     * Saves a finished picture, charging the creator's cost.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreate(Request $request, CharacterCreatorManager $service, $id) {
        $creator = CharacterCreator::visible(Auth::user())->with('currency', 'item')->findOrFail($id);
        $choices = json_decode((string) $request->input('choices'), true);

        if ($result = $service->createResult($creator, is_array($choices) ? $choices : [], Auth::user())) {
            flash('Picture saved!')->success();

            return redirect()->to('character-creator/pictures#picture-'.$result->id);
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back();
    }

    /**
     * Shows the member's saved pictures.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPictures() {
        return view('character_creator.pictures', [
            'results'    => CreatorResult::with('creator')->where('user_id', Auth::user()->id)->orderBy('id', 'DESC')->get(),
            'characters' => Character::where('user_id', Auth::user()->id)->orderBy('sort', 'DESC')->orderBy('id')->pluck('name', 'id'),
        ]);
    }
}
