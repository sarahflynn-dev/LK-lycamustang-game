<?php

namespace App\Services;

use App\Models\ArtRequest;
use App\Models\Currency\Currency;
use App\Models\Gallery\GallerySubmission;
use App\Models\Item\Item;
use App\Models\Mustang\GenoPreset;
use App\Models\Story\StoryCollection;
use App\Models\Story\StoryEffect;
use App\Models\Story\StoryEnding;
use App\Models\Story\StoryEndingClaim;
use App\Models\Story\StoryEpisode;
use App\Models\Story\StoryPage;
use App\Models\Story\StoryPlaythrough;
use App\Models\Story\StoryRoute;
use App\Models\Story\StoryStep;
use App\Models\Story\StoryStoryline;
use App\Models\Story\StoryTrack;
use App\Models\User\User;
use App\Models\User\UserCurrency;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StoryManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Story Manager
    |--------------------------------------------------------------------------
    |
    | Plays storylines: keeps each player's place, and handles their choices,
    | what they collect and give, and the endings they reach.
    |
    | The server decides every move from the saved page, and only moves forward.
    | Wherever both a user and a playthrough are locked, the user is locked first.
    |
    */

    /**
     * Whether a member of staff is trying the story out. Nothing is saved or granted.
     *
     * @var bool
     */
    private $isPreview = false;

    /**********************************************************************************************

        PLAYING

    **********************************************************************************************/

    /**
     * Gets the playthrough a user is in the middle of, if any.
     *
     * @param StoryStoryline $storyline
     * @param User           $user
     *
     * @return StoryPlaythrough|null
     */
    public function getActive($storyline, $user) {
        return StoryPlaythrough::where('user_id', $user->id)->where('storyline_id', $storyline->id)->where('status', 'active')->orderBy('id')->first();
    }

    /**
     * Checks whether a storyline's prerequisites keep a user out. Once they've started it, they stay in.
     *
     * @param StoryStoryline $storyline
     * @param User           $user
     *
     * @return bool
     */
    public function isLocked($storyline, $user) {
        return !$storyline->meetsPrerequisites($user) && !$this->getActive($storyline, $user)
            && !StoryEndingClaim::where('user_id', $user->id)->whereRelation('ending', 'storyline_id', $storyline->id)->exists();
    }

    /**
     * Starts a storyline, or carries on with the playthrough the user already has.
     *
     * @param StoryStoryline $storyline
     * @param User           $user
     *
     * @return bool|StoryPlaythrough
     */
    public function start($storyline, $user) {
        DB::beginTransaction();

        try {
            // Locking the user stops two quick clicks from starting two playthroughs.
            User::lockForUpdate()->find($user->id);

            if ($playthrough = $this->getActive($storyline, $user)) {
                return $this->commitReturn($playthrough);
            }
            if ($this->isLocked($storyline, $user)) {
                throw new \Exception('You don\'t meet the requirements for this storyline yet.');
            }

            $playthrough = StoryPlaythrough::create([
                'user_id'      => $user->id,
                'storyline_id' => $storyline->id,
                'status'       => 'active',
                'version'      => 0,
                'effects'      => [],
                'points'       => $storyline->points()->pluck('start', 'id')->all(),
            ]);
            $this->enterStoryline($playthrough, $storyline);

            return $this->commitReturn($playthrough);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves a waiting player on if the next part of the story has come out.
     *
     * @param StoryPlaythrough $playthrough
     *
     * @return bool|StoryPlaythrough
     */
    public function resume($playthrough) {
        if (!$playthrough->waiting_type || $playthrough->status != 'active') {
            return $playthrough;
        }

        DB::beginTransaction();

        try {
            User::lockForUpdate()->find($playthrough->user_id);
            $playthrough = StoryPlaythrough::lockForUpdate()->findOrFail($playthrough->id);
            $this->stopWaiting($playthrough);

            return $this->commitReturn($playthrough);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Makes the player's next move.
     *
     * @param StoryPlaythrough $playthrough
     * @param int              $version     the version the player was looking at when they clicked
     * @param int|null         $choiceId
     *
     * @return bool|StoryPlaythrough
     */
    public function advance($playthrough, $version, $choiceId = null) {
        DB::beginTransaction();

        try {
            if (!$this->isPreview) {
                User::lockForUpdate()->find($playthrough->user_id);
                $playthrough = StoryPlaythrough::lockForUpdate()->findOrFail($playthrough->id);
            }

            // A double click, or a move from another tab. They're shown where they really are instead.
            if ($playthrough->version != $version || $playthrough->status != 'active' || $this->isHeld($playthrough)) {
                return $this->commitReturn($playthrough);
            }

            $page = $playthrough->page;
            $user = $playthrough->user;
            $choices = $page->choices;

            if ($choices->count()) {
                $choice = $choices->firstWhere('id', $choiceId);
                if (!$choice) {
                    throw new \Exception('Please pick one of the choices.');
                }
                $this->makeChoice($playthrough, $page, $choice, $user);
            } else {
                if ($page->collect_type) {
                    $this->collect($playthrough, $page, $user);
                }
                // Staff trying the story out skip the art
                $this->needsArt($playthrough, $page) ? $this->wait($playthrough, 'art', $page->id) : $this->leavePage($playthrough, $page);
            }

            return $this->commitReturn($playthrough);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves a player past a page that's about to be deleted.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     */
    public function leaveDeletedPage($playthrough, $page) {
        if ($next = $this->pageAfter($page)) {
            $this->enterPage($playthrough, $next);
        } else {
            $this->wait($playthrough, 'after_episode', $page->episode_id);
        }
    }

    /**********************************************************************************************

        PREVIEW

    **********************************************************************************************/

    /**
     * Starts a preview for staff, from the beginning or from one page.
     *
     * @param StoryStoryline $storyline
     * @param User           $user
     * @param StoryPage|null $page
     *
     * @return StoryPlaythrough
     */
    public function startPreview($storyline, $user, $page = null) {
        $this->isPreview = true;

        $playthrough = new StoryPlaythrough([
            'user_id'      => $user->id,
            'storyline_id' => $storyline->id,
            'status'       => 'active',
            'version'      => 0,
            'effects'      => [],
            'points'       => $storyline->points()->pluck('start', 'id')->all(),
        ]);
        session()->put($this->previewKey($storyline->id), ['steps' => []]);

        if ($page) {
            // Pick up the music and effects from the pages before it
            $state = $this->stateBefore($page);
            $playthrough->music_id = $state['music_id'];
            $playthrough->effects = $state['effects'];
            $this->enterPage($playthrough, $page);
        } else {
            $this->enterStoryline($playthrough, $storyline);
        }

        return $playthrough;
    }

    /**
     * Gets the preview a member of staff has open.
     *
     * @param StoryStoryline $storyline
     *
     * @return StoryPlaythrough|null
     */
    public function getPreview($storyline) {
        $this->isPreview = true;
        $saved = session()->get($this->previewKey($storyline->id));

        return isset($saved['playthrough']) ? new StoryPlaythrough($saved['playthrough']) : null;
    }

    /**
     * Works out the music and effects that are already on when a page begins, from the earlier pages of its episode.
     *
     * @param StoryPage $page
     *
     * @return array
     */
    public function stateBefore($page) {
        $state = ['music_id' => null, 'effects' => []];
        foreach ($page->episode->pages()->with('effects')->get() as $earlier) {
            if ($earlier->id == $page->id) {
                break;
            }
            $state = $this->applyPage($state, $earlier);
        }

        return $state;
    }

    /**********************************************************************************************

        WHAT THE PLAYER SEES

    **********************************************************************************************/

    /**
     * Gets everything the player screen needs to show where a playthrough is up to.
     * Only ever includes the current page, so players can't read ahead.
     *
     * @param StoryPlaythrough $playthrough
     *
     * @return array
     */
    public function getState($playthrough) {
        $state = ['version' => $playthrough->version];
        if ($this->isPreview) {
            $names = $playthrough->storyline->points()->pluck('name', 'id');
            $state['points'] = collect($playthrough->points)->map(fn ($value, $id) => ['name' => $names[$id] ?? '?', 'value' => $value])->values();
        }

        if ($playthrough->status == 'completed') {
            return $state + ['status' => 'ending', 'ending' => $this->getEndingState($playthrough)];
        }
        if ($this->isHeld($playthrough)) {
            return $state + ($playthrough->waiting_type == 'art' && ($page = StoryPage::find($playthrough->waiting_id))
                ? ['status' => 'art', 'art' => $this->getArtState($playthrough, $page)]
                : ['status' => 'waiting']);
        }

        $page = $playthrough->page;
        $music = $playthrough->music_id ? StoryTrack::find($playthrough->music_id) : null;

        return $state + [
            'status'  => 'page',
            'episode' => $page->episode->route->chapter->name.' · '.$page->episode->name,
            'music'   => $music ? ['id' => $music->id, 'url' => $music->url, 'volume' => $music->volume] : null,
            'effects' => StoryEffect::whereIn('id', $playthrough->effects ?: [])->get()->map(fn ($effect) => self::effectData($effect))->values(),
            'action'  => $this->getAction($playthrough, $page),
        ] + $this->getScene($page, $playthrough->user);
    }

    /**
     * Gets what the player has read so far.
     *
     * @param StoryPlaythrough $playthrough
     *
     * @return array
     */
    public function getLog($playthrough) {
        $steps = $this->isPreview
            ? collect(session()->get($this->previewKey($playthrough->storyline_id))['steps'] ?? [])
            : $playthrough->steps()->get(['speaker', 'color', 'text', 'action']);

        return $steps->map(fn ($step) => ['speaker' => $step['speaker'], 'color' => $step['color'], 'text' => $step['text'], 'action' => $step['action'] ?? null])->values()->all();
    }

    /**
     * Gets an effect the way the player screen expects it.
     *
     * @param StoryEffect $effect
     *
     * @return array
     */
    public static function effectData($effect) {
        return $effect->only(['id', 'name', 'type', 'motion', 'color', 'amount', 'speed', 'opacity']) + ['url' => $effect->imageUrl];
    }

    /**********************************************************************************************

        CHOICES, COLLECTING AND GIVING

    **********************************************************************************************/

    /**
     * Finds the item or currency a page or choice uses.
     *
     * @param string $type
     * @param int    $id
     *
     * @return Currency|Item|null
     */
    public static function findAsset($type, $id) {
        return match ($type) {
            'Item'  => Item::find($id),
            'Geno'  => GenoPreset::find($id),
            default => Currency::where('is_user_owned', 1)->find($id),
        };
    }

    /**
     * Checks whether a page still needs a piece of art from the player. Once staff have approved one, replays don't ask again.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     *
     * @return bool
     */
    public function needsArt($playthrough, $page) {
        return $page->art_prompt && !$this->isPreview
            && !ArtRequest::where('type', 'story')->where('user_id', $playthrough->user_id)->where('target_id', $page->id)->where('status', 'Approved')->exists();
    }

    /**
     * Gets the picture, dialogue and sound of a page.
     *
     * @param StoryPage $page
     * @param User      $user
     *
     * @return array
     */
    private function getScene($page, $user) {
        $page->loadMissing('background', 'sound', 'sprites.sprite.set');
        $speaker = $page->speaker ? $page->sprites->firstWhere('position', $page->speaker) : null;

        return [
            'background' => $page->background?->imageUrl,
            'sprites'    => $page->sprites->map(fn ($sprite) => [
                'position'  => $sprite->position,
                'url'       => $sprite->sprite->imageUrl,
                'name'      => $sprite->sprite->set->name,
                'animation' => $sprite->animation,
                'flipped'   => (bool) $sprite->is_flipped,
            ])->values(),
            'speaker' => $speaker ? ['position' => $page->speaker, 'name' => $speaker->sprite->set->name, 'color' => $speaker->sprite->set->color] : null,
            'text'    => $this->readText($page, $user),
            'sound'   => $page->sound ? ['url' => $page->sound->url, 'volume' => $page->sound->volume] : null,
        ];
    }

    /**
     * Gets the buttons for a page: continue, collect or skip, or its choices.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     *
     * @return array
     */
    private function getAction($playthrough, $page) {
        if ($page->choices->count()) {
            return ['type' => 'choices', 'choices' => $page->choices->map(function ($choice) use ($playthrough) {
                $needs = $this->missingFor($playthrough, $choice);

                return [
                    'id'    => $choice->id,
                    'text'  => $choice->text,
                    'cost'  => $choice->give_type && ($asset = self::findAsset($choice->give_type, $choice->give_id)) ? 'Gives '.$choice->give_quantity.' '.$asset->name : null,
                    'needs' => $needs,
                ];
            })->values()];
        }

        if ($page->collect_type && $asset = self::findAsset($page->collect_type, $page->collect_id)) {
            $reason = $this->cannotCollect($playthrough, $page, $asset);

            return [
                'type'   => $reason ? 'skip' : 'collect',
                'name'   => $page->collect_quantity.' '.$asset->name,
                'image'  => $page->collect_type == 'Currency' ? $asset->currencyIconUrl : $asset->imageUrl,
                'reason' => $reason,
            ];
        }

        return ['type' => 'next'];
    }

    /**
     * Gets the screen that asks for art: what to draw, the piece staff are looking at, and the pieces that can be linked.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     *
     * @return array
     */
    private function getArtState($playthrough, $page) {
        $request = ArtRequest::where('type', 'story')->where('user_id', $playthrough->user_id)->where('target_id', $page->id)->with('submission')->orderByDesc('id')->first();
        $isPending = $request && $request->status == 'Pending';

        return [
            'prompt'     => str_replace('{player}', $playthrough->user->name, $page->art_prompt),
            'is_pending' => $isPending,
            'piece'      => $request?->submission?->title,
            'rejected'   => $request && $request->status == 'Rejected' ? ($request->staff_comments ?: 'Staff didn\'t leave a comment.') : null,
            'pieces'     => $isPending ? [] : GallerySubmission::entryChoices($playthrough->user)->orderByDesc('id')->take(100)->get(['id', 'title'])->map(fn ($piece) => ['id' => $piece->id, 'title' => $piece->title ?: 'Piece #'.$piece->id])->values(),
        ];
    }

    /**
     * Gets the ending screen.
     *
     * @param StoryPlaythrough $playthrough
     *
     * @return array
     */
    private function getEndingState($playthrough) {
        $ending = $playthrough->ending;
        $claim = $this->isPreview ? null : StoryEndingClaim::where('user_id', $playthrough->user_id)->where('ending_id', $ending->id)->first();

        return [
            'name'        => $ending->name,
            'description' => $ending->description,
            'image'       => $ending->imageUrl,
            'is_new'      => $claim && $claim->playthrough_id == $playthrough->id,
            'rewards'     => $claim ? ($claim->rewards ?: []) : $ending->rewards->filter(fn ($reward) => $reward->reward)->map(fn ($reward) => $reward->quantity.' '.$reward->reward->name)->values()->all(),
        ];
    }

    /**
     * Fills in the player's name.
     *
     * @param StoryPage $page
     * @param User      $user
     *
     * @return string
     */
    private function readText($page, $user) {
        return str_replace('{player}', $user->name, $page->text ?? '');
    }

    /**********************************************************************************************

        MOVING THROUGH THE STORY

    **********************************************************************************************/

    /**
     * Checks whether a player has to wait for the next part of the story.
     *
     * @param StoryPlaythrough $playthrough
     *
     * @return bool
     */
    private function isHeld($playthrough) {
        return $playthrough->waiting_type || !$playthrough->page || (!$this->isPreview && !$playthrough->page->episode->is_published);
    }

    /**
     * Enters the first route of the first chapter.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryStoryline   $storyline
     */
    private function enterStoryline($playthrough, $storyline) {
        $route = $storyline->chapters()->first()?->routes()->first();
        if (!$route) {
            throw new \Exception('This storyline doesn\'t have any chapters yet.');
        }
        $this->enterRoute($playthrough, $route);
    }

    /**
     * @param StoryPlaythrough $playthrough
     * @param StoryRoute       $route
     */
    private function enterRoute($playthrough, $route) {
        $episode = $route->episodes()->first();
        $episode ? $this->enterEpisode($playthrough, $episode) : $this->wait($playthrough, 'route', $route->id);
    }

    /**
     * @param StoryPlaythrough $playthrough
     * @param StoryEpisode     $episode
     */
    private function enterEpisode($playthrough, $episode) {
        $page = $episode->is_published || $this->isPreview ? $episode->pages()->first() : null;
        $page ? $this->enterPage($playthrough, $page) : $this->wait($playthrough, 'episode', $episode->id);
    }

    /**
     * Puts the player on a page and saves their place.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     */
    private function enterPage($playthrough, $page) {
        $state = $this->applyPage(['music_id' => $playthrough->music_id, 'effects' => $playthrough->effects ?: []], $page);

        $playthrough->fill([
            'page_id'      => $page->id,
            'waiting_type' => null,
            'waiting_id'   => null,
            'music_id'     => $state['music_id'],
            'effects'      => $state['effects'],
            'version'      => $playthrough->version + 1,
        ]);
        $this->save($playthrough);

        $speaker = $page->speaker ? $page->sprites()->where('position', $page->speaker)->first()?->sprite->set : null;
        $this->addStep($playthrough, [
            'page_id' => $page->id,
            'speaker' => $speaker?->name,
            'color'   => $speaker?->color,
            'text'    => $this->readText($page, $playthrough->user),
        ]);
    }

    /**
     * Follows a page's music and effect commands.
     *
     * @param array     $state
     * @param StoryPage $page
     *
     * @return array
     */
    private function applyPage($state, $page) {
        if ($page->music_action == 'begin') {
            $state['music_id'] = $page->music_id;
        } elseif ($page->music_action == 'end') {
            $state['music_id'] = null;
        }
        foreach ($page->effects as $change) {
            $state['effects'] = array_values(array_diff($state['effects'], [$change->effect_id]));
            if ($change->is_on) {
                $state['effects'][] = $change->effect_id;
            }
        }

        return $state;
    }

    /**
     * Gets the next page in the same episode.
     *
     * @param StoryPage $page
     *
     * @return StoryPage|null
     */
    private function pageAfter($page) {
        return $this->after(StoryPage::where('episode_id', $page->episode_id), $page);
    }

    /**
     * Gets whatever comes after a page, episode or route in its own list.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\Model                     $model
     *
     * @return \App\Models\Model|null
     */
    private function after($query, $model) {
        return $query->where(function ($query) use ($model) {
            $query->where('sort', '>', $model->sort)->orWhere(fn ($query) => $query->where('sort', $model->sort)->where('id', '>', $model->id));
        })->orderBy('sort')->orderBy('id')->first();
    }

    /**
     * Moves to the next page, or out of the episode if that was the last one.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     */
    private function leavePage($playthrough, $page) {
        $next = $this->pageAfter($page);
        $next ? $this->enterPage($playthrough, $next) : $this->leaveEpisode($playthrough, $page->episode);
    }

    /**
     * @param StoryPlaythrough $playthrough
     * @param StoryEpisode     $episode
     */
    private function leaveEpisode($playthrough, $episode) {
        $next = $this->after(StoryEpisode::where('route_id', $episode->route_id), $episode);
        $next ? $this->enterEpisode($playthrough, $next) : $this->leaveRoute($playthrough, $episode);
    }

    /**
     * Follows the first exit rule that fits the player's points.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryEpisode     $episode     the last one in the route
     */
    private function leaveRoute($playthrough, $episode) {
        foreach ($episode->route->exits as $exit) {
            if (!$exit->point_id || $this->pointsFit($playthrough, $exit->point_id, $exit->operator, $exit->value)) {
                return $this->goTo($playthrough, $exit->target_type, $exit->target_id);
            }
        }

        // Waits after the episode, not the route, so the player also moves on if another episode is added to the route
        $this->wait($playthrough, 'after_episode', $episode->id);
    }

    /**
     * Goes wherever a choice or exit leads.
     *
     * @param StoryPlaythrough $playthrough
     * @param string           $type
     * @param int              $id
     */
    private function goTo($playthrough, $type, $id) {
        $target = ['page' => StoryPage::class, 'episode' => StoryEpisode::class, 'route' => StoryRoute::class, 'ending' => StoryEnding::class][$type]::find($id);
        if (!$target) {
            throw new \Exception('This part of the story is missing. Please let the staff know.');
        }
        $this->{'enter'.ucfirst($type)}($playthrough, $target);
    }

    /**
     * Holds the player until the next part of the story comes out.
     *
     * @param StoryPlaythrough $playthrough
     * @param string           $type
     * @param int              $id
     */
    private function wait($playthrough, $type, $id) {
        if ($playthrough->waiting_type == $type && $playthrough->waiting_id == $id) {
            return;
        }
        $playthrough->fill(['page_id' => null, 'waiting_type' => $type, 'waiting_id' => $id, 'version' => $playthrough->version + 1]);
        $this->save($playthrough);
    }

    /**
     * Tries again to enter whatever the player is waiting for.
     *
     * @param StoryPlaythrough $playthrough
     */
    private function stopWaiting($playthrough) {
        if ($playthrough->waiting_type == 'art') {
            $page = StoryPage::find($playthrough->waiting_id);
            if ($page && !$this->needsArt($playthrough, $page)) {
                $this->leavePage($playthrough, $page);
            }

            return;
        }

        $target = $playthrough->waiting_type == 'route' ? StoryRoute::find($playthrough->waiting_id) : StoryEpisode::find($playthrough->waiting_id);
        if (!$target) {
            return;
        }

        match ($playthrough->waiting_type) {
            'episode'       => $this->enterEpisode($playthrough, $target),
            'after_episode' => $this->leaveEpisode($playthrough, $target),
            'route'         => $this->enterRoute($playthrough, $target),
        };
    }

    /**
     * Finishes the storyline, and grants the ending's rewards the first time the player gets there.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryEnding      $ending
     */
    private function enterEnding($playthrough, $ending) {
        $playthrough->fill([
            'status'       => 'completed',
            'ending_id'    => $ending->id,
            'page_id'      => null,
            'waiting_type' => null,
            'waiting_id'   => null,
            'music_id'     => null,
            'effects'      => [],
            'completed_at' => Carbon::now(),
            'version'      => $playthrough->version + 1,
        ]);
        $this->save($playthrough);

        if ($this->isPreview || StoryEndingClaim::where('user_id', $playthrough->user_id)->where('ending_id', $ending->id)->exists()) {
            return;
        }

        $assets = createAssetsArray();
        foreach ($ending->rewards as $reward) {
            addAsset($assets, $reward->reward, $reward->quantity);
        }
        $granted = fillUserAssets($assets, null, $playthrough->user, 'Story Ending', [
            'data'  => 'Reached the ending "'.e($ending->name).'" in '.e($ending->storyline->name),
            'notes' => null,
        ]);
        if ($granted === false) {
            throw new \Exception('Your rewards couldn\'t be given out, so your place has been kept. Please let the staff know.');
        }

        StoryEndingClaim::create([
            'user_id'        => $playthrough->user_id,
            'ending_id'      => $ending->id,
            'playthrough_id' => $playthrough->id,
            'rewards'        => collect($granted)->flatMap(fn ($group) => collect($group)->map(fn ($asset) => $asset['quantity'].' '.$asset['asset']->name)->values())->values()->all(),
            'created_at'     => Carbon::now(),
        ]);
    }

    /**
     * Picks a choice: takes what it costs, adds its points and follows it.
     *
     * @param StoryPlaythrough              $playthrough
     * @param StoryPage                     $page
     * @param \App\Models\Story\StoryChoice $choice
     * @param User                          $user
     */
    private function makeChoice($playthrough, $page, $choice, $user) {
        if ($needs = $this->missingFor($playthrough, $choice)) {
            throw new \Exception($needs.'.');
        }

        if ($choice->give_type && !$this->isPreview) {
            $this->give($user, $playthrough, $choice);
        }

        $points = $playthrough->points ?: [];
        foreach ($choice->points ?: [] as $id => $amount) {
            $points[$id] = ($points[$id] ?? 0) + $amount;
        }
        $playthrough->points = $points;

        $this->noteAction($playthrough, 'Chose: '.$choice->text);

        $choice->target_type == 'next' ? $this->leavePage($playthrough, $page) : $this->goTo($playthrough, $choice->target_type, $choice->target_id);
    }

    /**
     * Explains what a player still needs before they can pick a choice, or null if they can.
     *
     * @param StoryPlaythrough              $playthrough
     * @param \App\Models\Story\StoryChoice $choice
     *
     * @return string|null
     */
    private function missingFor($playthrough, $choice) {
        // Points are hidden, so players are only told that something is missing
        if ($choice->require_point_id && !$this->pointsFit($playthrough, $choice->require_point_id, $choice->require_operator, $choice->require_value)) {
            return 'Your earlier choices have closed this path';
        }

        if ($choice->give_type) {
            $asset = self::findAsset($choice->give_type, $choice->give_id);
            if (!$asset) {
                return 'This isn\'t available right now';
            }
            if (!$this->isPreview && $this->countAvailable($playthrough->user_id, $choice->give_type, $asset->id) < $choice->give_quantity) {
                return 'Needs '.$choice->give_quantity.' '.$asset->name;
            }
        }

        return null;
    }

    /**
     * Compares a player's points with a rule.
     *
     * @param StoryPlaythrough $playthrough
     * @param int              $pointId
     * @param string           $operator
     * @param int              $value
     *
     * @return bool
     */
    private function pointsFit($playthrough, $pointId, $operator, $value) {
        $points = $playthrough->points[$pointId] ?? 0;

        return match ($operator) {
            '>='    => $points >= $value,
            '<='    => $points <= $value,
            default => $points == $value,
        };
    }

    /**
     * Counts how much of something a player can hand over. Leaves out items held in trades, submissions and so on.
     *
     * @param int    $userId
     * @param string $type
     * @param int    $id
     *
     * @return int
     */
    private function countAvailable($userId, $type, $id) {
        if ($type == 'Currency') {
            return (int) UserCurrency::where('user_id', $userId)->where('currency_id', $id)->value('quantity');
        }

        return UserItem::where('user_id', $userId)->where('item_id', $id)->where('count', '>', 0)->get()->sum(fn ($stack) => max(0, $stack->availableQuantity));
    }

    /**
     * Takes a choice's cost from the player.
     *
     * @param User                          $user
     * @param StoryPlaythrough              $playthrough
     * @param \App\Models\Story\StoryChoice $choice
     */
    private function give($user, $playthrough, $choice) {
        $note = 'Given in the story '.e($playthrough->storyline->name);

        if ($choice->give_type == 'Currency') {
            $service = new CurrencyManager;
            if (!$service->debitCurrency($user, null, 'Story Mode', $note, Currency::find($choice->give_id), $choice->give_quantity)) {
                throw new \Exception($service->errors()->first('error'));
            }

            return;
        }

        $left = $choice->give_quantity;
        $service = new InventoryManager;
        foreach (UserItem::where('user_id', $user->id)->where('item_id', $choice->give_id)->where('count', '>', 0)->lockForUpdate()->get() as $stack) {
            $take = min($left, max(0, $stack->availableQuantity));
            if ($take && !$service->debitStack($user, 'Story Mode', ['data' => $note], $stack, $take)) {
                throw new \Exception($service->errors()->first('error'));
            }
            $left -= $take;
        }
        if ($left > 0) {
            throw new \Exception('You don\'t have enough to give.');
        }
    }

    /**
     * Gives the player what's on the page, unless they can't have it. Then the page is just skipped.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     * @param User             $user
     */
    private function collect($playthrough, $page, $user) {
        $asset = self::findAsset($page->collect_type, $page->collect_id);
        if (!$asset || $this->cannotCollect($playthrough, $page, $asset)) {
            $this->noteAction($playthrough, 'Skipped'.($asset ? ': '.$asset->name : ''));

            return;
        }

        if (!$this->isPreview) {
            $note = 'Collected in the story '.e($playthrough->storyline->name);
            if ($page->collect_type == 'Item') {
                $service = new InventoryManager;
                $isDone = $service->creditItem(null, $user, 'Story Mode', ['data' => $note, 'notes' => null], $asset, $page->collect_quantity);
            } elseif ($page->collect_type == 'Geno') {
                $service = new GenoGenerator;
                $isDone = $service->grantPreset($asset, 1, $user);
            } else {
                $service = new CurrencyManager;
                $isDone = $service->creditCurrency(null, $user, 'Story Mode', $note, $asset, $page->collect_quantity);
            }
            if (!$isDone) {
                throw new \Exception($service->errors()->first('error'));
            }
            if ($page->collect_once) {
                StoryCollection::firstOrCreate(['user_id' => $user->id, 'page_id' => $page->id]);
            }
        }

        $this->noteAction($playthrough, 'Collected: '.$page->collect_quantity.' '.$asset->name, true);
    }

    /**
     * Explains why a player can't collect what's on a page, or null if they can.
     *
     * @param StoryPlaythrough $playthrough
     * @param StoryPage        $page
     * @param Currency|Item    $asset
     *
     * @return string|null
     */
    private function cannotCollect($playthrough, $page, $asset) {
        if ($this->isPreview) {
            return null;
        }

        if ($page->collect_type == 'Item' && $asset->category?->is_story_mode
            && UserItem::where('user_id', $playthrough->user_id)->where('item_id', $asset->id)->where('count', '>', 0)->exists()) {
            return 'You already have this';
        }

        // Covers "Once per player" pages, and stories edited so that they loop back to the same page
        if (($page->collect_once && StoryCollection::where('user_id', $playthrough->user_id)->where('page_id', $page->id)->exists())
            || $playthrough->steps()->where('page_id', $page->id)->where('is_collected', 1)->exists()) {
            return 'You\'ve already collected this';
        }

        return null;
    }

    /**********************************************************************************************

        SAVING

    **********************************************************************************************/

    /**
     * Saves the player's place, or keeps it in the session for a preview.
     *
     * @param StoryPlaythrough $playthrough
     */
    private function save($playthrough) {
        // The page may have changed, so don't keep the old one loaded
        $playthrough->unsetRelation('page')->unsetRelation('ending');

        if (!$this->isPreview) {
            $playthrough->save();

            return;
        }

        $key = $this->previewKey($playthrough->storyline_id);
        session()->put($key, ['playthrough' => $playthrough->only($playthrough->getFillable())] + session()->get($key, ['steps' => []]));
    }

    /**
     * Adds a page to the player's log.
     *
     * @param StoryPlaythrough $playthrough
     * @param array            $step
     */
    private function addStep($playthrough, $step) {
        if ($this->isPreview) {
            session()->push($this->previewKey($playthrough->storyline_id).'.steps', $step);
        } else {
            StoryStep::create(['playthrough_id' => $playthrough->id] + $step);
        }
    }

    /**
     * Notes what the player did on the current page.
     *
     * @param StoryPlaythrough $playthrough
     * @param string           $action
     * @param bool             $isCollected
     */
    private function noteAction($playthrough, $action, $isCollected = false) {
        if ($this->isPreview) {
            $key = $this->previewKey($playthrough->storyline_id).'.steps';
            $steps = session()->get($key, []);
            $steps[count($steps) - 1]['action'] = $action;
            session()->put($key, $steps);
        } else {
            StoryStep::where('playthrough_id', $playthrough->id)->orderByDesc('id')->first()?->update(['action' => mb_substr($action, 0, 300), 'is_collected' => $isCollected]);
        }
    }

    /**
     * @param int $storylineId
     *
     * @return string
     */
    private function previewKey($storylineId) {
        return 'story_preview.'.$storylineId;
    }
}
