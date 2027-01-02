<?php

namespace App\Http\Controllers\Admin\Story;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Mustang\GenoPreset;
use App\Models\Prerequisite\Prerequisite;
use App\Models\Story\StoryBackground;
use App\Models\Story\StoryChoice;
use App\Models\Story\StoryEffect;
use App\Models\Story\StoryEnding;
use App\Models\Story\StoryEpisode;
use App\Models\Story\StoryPage;
use App\Models\Story\StoryPlaythrough;
use App\Models\Story\StoryRoute;
use App\Models\Story\StorySpriteSet;
use App\Models\Story\StoryStoryline;
use App\Models\Story\StoryTrack;
use App\Services\StoryManager;
use App\Services\StoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StorylineController extends StoryAdminController {
    /**********************************************************************************************

        STORYLINES

    **********************************************************************************************/

    /**
     * Shows every storyline.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.story.storylines', [
            'storylines' => StoryStoryline::withCount(['chapters', 'endings', 'playthroughs'])->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    /**
     * Shows the form for creating a storyline.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreate() {
        return view('admin.story.storyline', ['storyline' => new StoryStoryline]);
    }

    /**
     * Shows a storyline with its chapters, routes, episodes and endings.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEdit(StoryService $service, $id) {
        $storyline = StoryStoryline::with(['chapters.routes.episodes' => fn ($query) => $query->withCount('pages'), 'chapters.routes.exits', 'chapters.routes.chapter', 'endings.rewards', 'points'])->findOrFail($id);

        return view('admin.story.storyline', [
            'storyline'  => $storyline,
            'check'      => $service->check($storyline),
            'routeNames' => $storyline->chapters->flatMap->routes->mapWithKeys(fn ($route) => [$route->id => $route->fullName]),
            'pointNames' => $storyline->points->pluck('name', 'id'),
        ]);
    }

    /**
     * Creates or edits a storyline.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEdit(Request $request, StoryService $service, $id = null) {
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'summary'        => 'nullable|string|max:500',
            'description'    => 'nullable|string|max:20000',
            'image'          => $this->imageRules(),
            'remove_image'   => 'nullable',
            'points'         => 'nullable|array|max:20',
            'points.*.id'    => 'nullable|integer',
            'points.*.name'  => 'nullable|string|max:50',
            'points.*.start' => 'nullable|integer|between:-10000,10000',
        ] + Prerequisite::$rules, [], Prerequisite::$attributeNames);
        $storyline = $service->saveStoryline($id ? StoryStoryline::findOrFail($id) : null, $data, Auth::user());

        return $this->respond($service, $storyline, $id ? 'Storyline saved.' : 'Storyline created. Your first chapter and episode are ready to fill in.', $storyline ? $storyline->adminUrl : null);
    }

    /**
     * Publishes or hides a storyline.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postPublish(Request $request, StoryService $service, $id) {
        $isPublished = $request->boolean('is_published');

        return $this->respond($service, $service->publishStoryline(StoryStoryline::findOrFail($id), $isPublished, Auth::user()), $isPublished ? 'Published. Players can start this storyline now.' : 'Hidden. Players keep their place for when it\'s published again.');
    }

    /**
     * Deletes a storyline.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(StoryService $service, $id) {
        return $this->respond($service, $service->deleteStoryline(StoryStoryline::findOrFail($id), Auth::user()), 'Storyline deleted.', url('admin/story/storylines'));
    }

    /**********************************************************************************************

        CHAPTERS, ROUTES, EPISODES AND ENDINGS

    **********************************************************************************************/

    /**
     * Saves a new order for a list.
     *
     * @param string $type
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postSort(Request $request, StoryService $service, $type) {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        if (!$service->sort($type, $data['ids'], Auth::user())) {
            return response()->json(['error' => $service->errors()->first('error')], 422);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Adds a chapter, route, episode or ending.
     *
     * @param string $type
     * @param int    $parentId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postAddPart(Request $request, StoryService $service, $type, $parentId) {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $part = $service->addPart($type, $parentId, $data['name'], Auth::user());

        return $this->respond($service, $part, 'Added.', $part && $type == 'endings' ? $part->adminUrl : null);
    }

    /**
     * Renames a chapter, route or episode, and publishes or hides episodes.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditPart(Request $request, StoryService $service, $type, $id) {
        $data = $request->validate(['name' => 'required|string|max:100', 'is_published' => 'nullable']);

        return $this->respond($service, $service->updatePart($type, $this->findPart($type, $id), $data, Auth::user()), 'Saved.');
    }

    /**
     * Deletes a chapter, route, episode or ending.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeletePart(StoryService $service, $type, $id) {
        $part = $this->findPart($type, $id);
        $storyline = match ($type) {
            'episodes' => $part->route->chapter->storyline,
            'routes'   => $part->chapter->storyline,
            default    => $part->storyline,
        };

        return $this->respond($service, $service->deletePart($type, $part, Auth::user()), 'Deleted.', $storyline->adminUrl);
    }

    /**
     * Shows the form for choosing where a route leads.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getRoute(StoryService $service, $id) {
        $route = StoryRoute::with('exits', 'chapter.storyline.points')->findOrFail($id);

        return view('admin.story.route', ['route' => $route, 'storyline' => $route->chapter->storyline, 'targets' => $service->getTargets($route)]);
    }

    /**
     * Saves where a route leads.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postExits(Request $request, StoryService $service, $id) {
        $data = $request->validate([
            'exits'            => 'nullable|array|max:30',
            'exits.*.target'   => 'nullable|string',
            'exits.*.point_id' => 'nullable|integer',
            'exits.*.operator' => ['nullable', 'required_with:exits.*.point_id', Rule::in(array_keys(config('lorekeeper.story.operators')))],
            'exits.*.value'    => 'nullable|integer|between:-10000,10000',
        ]);

        return $this->respond($service, $service->saveExits(StoryRoute::findOrFail($id), $data['exits'] ?? [], Auth::user()), 'Saved.');
    }

    /**
     * Shows the form for editing an ending.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEnding($id) {
        $ending = StoryEnding::with('rewards', 'storyline')->withCount('claims')->findOrFail($id);

        return view('admin.story.ending', ['ending' => $ending, 'storyline' => $ending->storyline]);
    }

    /**
     * Saves an ending and its rewards.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEnding(Request $request, StoryService $service, $id) {
        $data = $request->validate([
            'name'              => 'required|string|max:100',
            'description'       => 'nullable|string|max:5000',
            'image'             => $this->imageRules(),
            'remove_image'      => 'nullable',
            'rewardable_type'   => 'nullable|array',
            'rewardable_type.*' => ['nullable', Rule::in(['Item', 'Currency', 'LootTable', 'Geno'])],
            'rewardable_id'     => 'nullable|array',
            'rewardable_id.*'   => 'nullable|integer',
            'quantity'          => 'nullable|array',
            'quantity.*'        => 'nullable|integer|between:1,1000000',
        ]);

        // A reward that was never picked sends no ID, which would shift every reward after it
        if (count($data['rewardable_type'] ?? []) != count($data['rewardable_id'] ?? [])) {
            flash('Please pick something for every reward, or remove the empty ones.')->error();

            return redirect()->back()->withInput();
        }

        return $this->respond($service, $service->saveEnding(StoryEnding::findOrFail($id), $data, Auth::user()), 'Ending saved.');
    }

    /**********************************************************************************************

        EPISODES AND PAGES

    **********************************************************************************************/

    /**
     * Shows an episode's pages.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEpisode($id) {
        $episode = StoryEpisode::with('route.chapter.storyline', 'pages.background', 'pages.sprites.sprite.set', 'pages.choices', 'pages.music')->findOrFail($id);

        return view('admin.story.episode', [
            'episode'   => $episode,
            'storyline' => $episode->route->chapter->storyline,
            'players'   => StoryPlaythrough::where('status', 'active')->whereIn('page_id', $episode->pages->pluck('id'))->count(),
        ]);
    }

    /**
     * Adds a page and opens it.
     *
     * @param int $episodeId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postAddPage(Request $request, StoryService $service, $episodeId) {
        $episode = StoryEpisode::findOrFail($episodeId);
        $page = $service->addPage($episode, $request->get('after') ? $episode->pages()->findOrFail($request->get('after')) : null, Auth::user());

        return $this->respond($service, $page, 'Page added.', $page ? $page->adminUrl : null);
    }

    /**
     * Shows the page editor.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPage(StoryService $service, StoryManager $manager, $id) {
        $page = StoryPage::with('sprites', 'effects', 'choices', 'episode.route.chapter.storyline.points')->findOrFail($id);
        $pages = $page->episode->pages()->pluck('id');
        $number = $pages->search($page->id) + 1;
        $before = $manager->stateBefore($page);

        return view('admin.story.page', [
            'page'       => $page,
            'storyline'  => $page->episode->route->chapter->storyline,
            'number'     => $number,
            'total'      => $pages->count(),
            'previousId' => $pages[$number - 2] ?? null,
            'nextId'     => $pages[$number] ?? null,
            'targets'    => ['next' => 'The next page'] + $service->getTargets($page->episode->route, $page),
            'assets'     => [
                'Items'      => Item::orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($item) => ['Item:'.$item->id => $item->name])->all(),
                'Currencies' => Currency::where('is_user_owned', 1)->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($currency) => ['Currency:'.$currency->id => $currency->name])->all(),
            ],
            'genoPresets' => GenoPreset::orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($preset) => ['Geno:'.$preset->id => $preset->name])->all(),
            'storyItems'  => Item::whereHas('category', fn ($query) => $query->where('is_story_mode', 1))->pluck('id')->map(fn ($id) => 'Item:'.$id),
            'music'       => StoryTrack::where('type', 'music')->orderBy('name')->pluck('name', 'id'),
            'sounds'      => StoryTrack::where('type', 'sound')->orderBy('name')->pluck('name', 'id'),
            'playing'     => $before['music_id'] ? StoryTrack::find($before['music_id'])?->name : null,
            'activeIds'   => $before['effects'],
            'effects'     => StoryEffect::orderBy('name')->get()->keyBy('id'),
            'backgrounds' => StoryBackground::orderBy('name')->get()->map(fn ($background) => ['id' => $background->id, 'name' => $background->name, 'url' => $background->imageUrl]),
            'sprites'     => StorySpriteSet::with('sprites')->orderBy('name')->get()->flatMap(fn ($set) => $set->sprites->map(fn ($sprite) => [
                'id'    => $sprite->id,
                'set'   => $set->name,
                'name'  => $set->name.': '.$sprite->name,
                'color' => $set->color,
                'url'   => $sprite->imageUrl,
            ])),
        ]);
    }

    /**
     * Rebuilds a choice from a form that couldn't be saved, so nothing has to be typed again.
     *
     * @param array $data
     *
     * @return StoryChoice
     */
    public static function oldChoice($data) {
        [$targetType, $targetId] = array_pad(explode(':', $data['target'] ?? '', 2), 2, null);
        [$giveType, $giveId] = array_pad(explode(':', $data['give'] ?? '', 2), 2, null);
        $choice = new StoryChoice(['target_type' => $targetType, 'target_id' => $targetId, 'give_type' => $giveType, 'give_id' => $giveId]
            + array_intersect_key($data, array_flip(['text', 'points', 'give_quantity', 'require_point_id', 'require_operator', 'require_value'])));

        return $choice->forceFill(['id' => $data['id'] ?? null]);
    }

    /**
     * Saves a page.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postPage(Request $request, StoryService $service, $id) {
        $page = StoryPage::findOrFail($id);
        $operators = Rule::in(array_keys(config('lorekeeper.story.operators')));
        $data = $request->validate([
            'background_id'              => 'nullable|exists:story_backgrounds,id',
            'sprites'                    => 'nullable|array:'.implode(',', array_keys(config('lorekeeper.story.positions'))),
            'sprites.*.sprite_id'        => 'nullable|exists:story_sprites,id',
            'sprites.*.animation'        => ['nullable', Rule::in(array_keys(config('lorekeeper.story.animations')))],
            'sprites.*.is_flipped'       => 'nullable',
            'speaker'                    => ['nullable', Rule::in(array_keys(config('lorekeeper.story.positions')))],
            'text'                       => 'nullable|string|max:2000',
            'music_action'               => ['nullable', Rule::in(['begin', 'end'])],
            'music_id'                   => 'nullable|integer',
            'sound_id'                   => ['nullable', Rule::exists('story_tracks', 'id')->where('type', 'sound')],
            'effects'                    => 'nullable|array:'.StoryEffect::pluck('id')->implode(','),
            'effects.*'                  => ['nullable', Rule::in(['on', 'off'])],
            'collect'                    => 'nullable|string',
            'collect_quantity'           => 'nullable|integer|between:1,1000000',
            'collect_once'               => 'nullable',
            'asks_art'                   => 'nullable',
            'art_prompt'                 => 'nullable|string|max:1000',
            'choices'                    => 'nullable|array',
            'choices.*.id'               => 'nullable|integer',
            'choices.*.text'             => 'nullable|string|max:200',
            'choices.*.target'           => 'nullable|string',
            'choices.*.points'           => 'nullable|array',
            'choices.*.points.*'         => 'nullable|integer|between:-1000,1000',
            'choices.*.give'             => 'nullable|string',
            'choices.*.give_quantity'    => 'nullable|integer|between:1,1000000',
            'choices.*.require_point_id' => 'nullable|integer',
            'choices.*.require_operator' => ['nullable', 'required_with:choices.*.require_point_id', $operators],
            'choices.*.require_value'    => 'nullable|integer|between:-10000,10000',
        ], ['array' => 'Something on this page no longer exists. Please refresh and try again.']);

        $saved = $service->savePage($page, $data, Auth::user());

        // "Save and add page" keeps the writing going
        if ($saved && $request->get('then') == 'add') {
            return $this->postAddPage(new Request(['after' => $page->id]), $service, $page->episode_id);
        }

        return $this->respond($service, $saved, 'Page saved.', $page->adminUrl);
    }

    /**
     * Deletes a page.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeletePage(StoryService $service, $id) {
        $page = StoryPage::findOrFail($id);

        return $this->respond($service, $service->deletePage($page, Auth::user()), 'Page deleted.', $page->episode->adminUrl);
    }

    /**********************************************************************************************

        PREVIEW

    **********************************************************************************************/

    /**
     * Shows the story as a player would see it.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPreview(Request $request, $id) {
        $storyline = StoryStoryline::findOrFail($id);
        $page = $request->get('page') ? $this->findPage($storyline, $request->get('page')) : null;

        return view('admin.story.preview', ['storyline' => $storyline, 'page' => $page]);
    }

    /**
     * Starts the preview over.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postPreviewPlay(Request $request, StoryManager $manager, $id) {
        $storyline = StoryStoryline::findOrFail($id);

        try {
            $page = $request->get('page') ? $this->findPage($storyline, $request->get('page')) : null;

            return response()->json($manager->getState($manager->startPreview($storyline, Auth::user(), $page)));
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Makes the next move in the preview.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postPreviewAdvance(Request $request, StoryManager $manager, $id) {
        $playthrough = $manager->getPreview(StoryStoryline::findOrFail($id));
        if (!$playthrough) {
            return response()->json(['error' => 'This preview has ended. Please refresh the page.'], 422);
        }
        $playthrough = $manager->advance($playthrough, $request->integer('version'), $request->integer('choice'));

        return $playthrough ? response()->json($manager->getState($playthrough)) : response()->json(['error' => $manager->errors()->first('error')], 422);
    }

    /**
     * Gets what has been read so far in the preview.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPreviewLog(StoryManager $manager, $id) {
        $playthrough = $manager->getPreview(StoryStoryline::findOrFail($id));

        return response()->json($playthrough ? $manager->getLog($playthrough) : []);
    }

    /**********************************************************************************************

        PLAYER PROGRESS

    **********************************************************************************************/

    /**
     * Shows who is playing and how far they are.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getProgress(Request $request) {
        return view('admin.story.progress', [
            'storylines'   => StoryStoryline::orderBy('sort')->orderBy('id')->pluck('name', 'id'),
            'playthroughs' => StoryPlaythrough::with('user.rank', 'storyline', 'ending', 'page.episode.route.chapter')
                ->when($request->get('name'), fn ($query, $name) => $query->whereHas('user', fn ($query) => $query->where('name', 'LIKE', '%'.$name.'%')))
                ->when($request->get('storyline'), fn ($query, $id) => $query->where('storyline_id', $id))
                ->when($request->get('status'), fn ($query, $status) => $query->where('status', $status))
                ->orderBy('updated_at', $request->get('sort') == 'oldest' ? 'ASC' : 'DESC')->orderByDesc('id')->paginate(30)->appends($request->query()),
        ]);
    }

    /**
     * Clears a player's unfinished playthrough, so they can start the storyline over.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postReset(StoryService $service, $id) {
        return $this->respond($service, $service->resetPlaythrough(StoryPlaythrough::findOrFail($id), Auth::user()), 'Progress reset. They can start this storyline over.');
    }

    /**
     * Finds a chapter, route, episode or ending.
     *
     * @param string $type
     * @param int    $id
     *
     * @return \App\Models\Model
     */
    private function findPart($type, $id) {
        return StoryService::PARTS[$type][0]::findOrFail($id);
    }

    /**
     * @param StoryStoryline $storyline
     * @param int            $id
     *
     * @return StoryPage
     */
    private function findPage($storyline, $id) {
        return StoryPage::whereHas('episode.route.chapter', fn ($query) => $query->where('storyline_id', $storyline->id))->findOrFail($id);
    }
}
