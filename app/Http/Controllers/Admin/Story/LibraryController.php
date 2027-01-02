<?php

namespace App\Http\Controllers\Admin\Story;

use App\Helpers\ListSort;
use App\Models\Character\Character;
use App\Models\Story\StoryBackground;
use App\Models\Story\StoryEffect;
use App\Models\Story\StorySprite;
use App\Models\Story\StorySpriteSet;
use App\Models\Story\StoryTrack;
use App\Services\StoryManager;
use App\Services\StoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LibraryController extends StoryAdminController {
    /**********************************************************************************************

        SPRITE SETS

    **********************************************************************************************/

    /**
     * Shows the sprite sets.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSpriteSets(Request $request) {
        return view('admin.story.sprite_sets', [
            'sets' => ListSort::apply(StorySpriteSet::with('sprites', 'character')
                ->when($request->get('name'), fn ($query, $name) => $query->where('name', 'LIKE', '%'.$name.'%')), 'alpha')
                ->paginate(24)->appends($request->query()),
        ]);
    }

    /**
     * Shows the form for creating or editing a sprite set.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSpriteSet($id = null) {
        return view('admin.story.sprite_set', [
            'set'        => $id ? StorySpriteSet::with('sprites')->findOrFail($id) : new StorySpriteSet(['color' => '#b2501f']),
            'characters' => Character::orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($character) => [$character->id => $character->name.' (#'.$character->id.')']),
        ]);
    }

    /**
     * Creates or edits a sprite set.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSpriteSet(Request $request, StoryService $service, $id = null) {
        $data = $request->validate([
            'character_id' => ($id ? 'nullable' : 'required').'|integer',
            'name'         => 'required|string|max:100',
            'color'        => self::COLOR,
        ] + ($id ? [] : ['image' => $this->imageRules(true)]), ['character_id.required' => 'Please choose a character.', 'image.required' => 'Please add a default sprite.']);
        $set = $service->saveSpriteSet($id ? StorySpriteSet::findOrFail($id) : null, $data + ['character_id' => null], Auth::user());

        return $this->respond($service, $set, $id ? 'Sprite set saved.' : 'Sprite set created. You can add more sprites below.', $set ? $set->adminUrl : null);
    }

    /**
     * Adds a sprite to a set, or edits one.
     *
     * @param int      $id
     * @param int|null $spriteId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSprite(Request $request, StoryService $service, $id, $spriteId = null) {
        $set = StorySpriteSet::findOrFail($id);
        $data = $request->validate(['name' => 'required|string|max:50', 'image' => $this->imageRules(!$spriteId), 'is_default' => 'nullable']);
        $sprite = $spriteId ? StorySprite::where('sprite_set_id', $set->id)->findOrFail($spriteId) : null;

        return $this->respond($service, $service->saveSprite($set, $sprite, $data, Auth::user()), $sprite ? 'Sprite saved.' : 'Sprite added.');
    }

    /**********************************************************************************************

        BACKGROUNDS

    **********************************************************************************************/

    /**
     * Shows the background art library.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getBackgrounds(Request $request) {
        return view('admin.story.backgrounds', [
            'backgrounds' => ListSort::apply(StoryBackground::when($request->get('name'), fn ($query, $name) => $query->where('name', 'LIKE', '%'.$name.'%')), 'alpha')
                ->paginate(24)->appends($request->query()),
        ]);
    }

    /**
     * Adds or edits a background.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postBackground(Request $request, StoryService $service, $id = null) {
        $data = $request->validate(['name' => 'required|string|max:100', 'credit' => 'nullable|string|max:191', 'image' => $this->imageRules(!$id)]);

        return $this->respond($service, $service->saveBackground($id ? StoryBackground::findOrFail($id) : null, $data, Auth::user()), $id ? 'Background saved.' : 'Background added.');
    }

    /**********************************************************************************************

        MUSIC AND SOUNDS

    **********************************************************************************************/

    /**
     * Shows the music and sound library.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTracks(Request $request) {
        $type = $request->get('type') == 'sound' ? 'sound' : 'music';

        return view('admin.story.tracks', [
            'type'   => $type,
            'tracks' => ListSort::apply(StoryTrack::where('type', $type)
                ->when($request->get('name'), fn ($query, $name) => $query->where('name', 'LIKE', '%'.$name.'%')), 'alpha')
                ->paginate(20)->appends($request->query()),
        ]);
    }

    /**
     * Adds or edits a track.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTrack(Request $request, StoryService $service, $id = null) {
        $data = $request->validate([
            'type'   => [$id ? 'nullable' : 'required', Rule::in(['music', 'sound'])],
            'name'   => 'required|string|max:100',
            'credit' => 'nullable|string|max:191',
            'volume' => 'required|integer|min:0|max:100',
            'file'   => [$id ? 'nullable' : 'required', 'file', 'max:'.config('lorekeeper.story.audio_limit'), function ($attribute, $file, $fail) {
                // Audio is often reported as video or as plain data, so the extension is what decides. It's also the one the file is saved with.
                if (!in_array(strtolower($file->getClientOriginalExtension()), ['mp3', 'ogg', 'm4a', 'wav'])
                    || !preg_match('#^(audio/|video/(mp4|ogg|webm)|application/(ogg|octet-stream))#', $file->getMimeType())) {
                    $fail('The file has to be an MP3, OGG, M4A or WAV.');
                }
            }],
        ]);

        return $this->respond($service, $service->saveTrack($id ? StoryTrack::findOrFail($id) : null, $data, Auth::user()), $id ? 'Track saved.' : 'Track added.');
    }

    /**********************************************************************************************

        EFFECTS

    **********************************************************************************************/

    /**
     * Shows the effects library.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEffects() {
        return view('admin.story.effects', ['effects' => StoryEffect::orderBy('name')->get()]);
    }

    /**
     * Shows the form for creating or editing an effect. New ones can start as a copy of another.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEffect(Request $request, $id = null) {
        $effect = $id ? StoryEffect::findOrFail($id) : new StoryEffect(['type' => 'image', 'motion' => 'still', 'color' => '#ffffff', 'amount' => 50, 'speed' => 50, 'opacity' => 100]);
        if (!$id && $copy = StoryEffect::where('type', '!=', 'image')->find($request->get('copy'))) {
            $effect = $copy->replicate()->fill(['name' => $copy->name.' 2']);
        }

        return view('admin.story.effect', [
            'effect'     => $effect,
            'effectData' => StoryManager::effectData($effect),
            'background' => StoryBackground::inRandomOrder()->first(),
        ]);
    }

    /**
     * Creates or edits an effect.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEffect(Request $request, StoryService $service, $id = null) {
        $data = $request->validate([
            'type'    => [$id ? 'nullable' : 'required', Rule::in(array_merge(['image'], array_keys(config('lorekeeper.story.effects'))))],
            'name'    => 'required|string|max:50',
            'motion'  => ['nullable', Rule::in(array_keys(config('lorekeeper.story.motions')))],
            'color'   => ['nullable', self::COLOR[1]],
            'amount'  => 'required|integer|min:1|max:100',
            'speed'   => 'required|integer|min:1|max:100',
            'opacity' => 'required|integer|min:5|max:100',
            'image'   => $this->imageRules(),
        ]);

        return $this->respond($service, $service->saveEffect($id ? StoryEffect::findOrFail($id) : null, $data, Auth::user()), 'Effect saved.', url('admin/story/effects'));
    }

    /**********************************************************************************************

        DELETING

    **********************************************************************************************/

    /**
     * Deletes something from one of the libraries.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(StoryService $service, $type, $id) {
        $class = ['sprite-sets' => StorySpriteSet::class, 'sprites' => StorySprite::class, 'backgrounds' => StoryBackground::class, 'tracks' => StoryTrack::class, 'effects' => StoryEffect::class][$type];
        $isOwnPage = in_array($type, ['sprite-sets', 'effects']);

        return $this->respond($service, $service->deleteFromLibrary($class::findOrFail($id), Auth::user()), 'Deleted.', $isOwnPage ? url('admin/story/'.$type) : null);
    }
    private const COLOR = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
}
