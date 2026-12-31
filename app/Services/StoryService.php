<?php

namespace App\Services;

use App\Models\ArtRequest;
use App\Models\Character\Character;
use App\Models\Story\StoryBackground;
use App\Models\Story\StoryChapter;
use App\Models\Story\StoryChoice;
use App\Models\Story\StoryEffect;
use App\Models\Story\StoryEnding;
use App\Models\Story\StoryEpisode;
use App\Models\Story\StoryExit;
use App\Models\Story\StoryPage;
use App\Models\Story\StoryPageEffect;
use App\Models\Story\StoryPageSprite;
use App\Models\Story\StoryPlaythrough;
use App\Models\Story\StoryPoint;
use App\Models\Story\StoryRoute;
use App\Models\Story\StorySprite;
use App\Models\Story\StorySpriteSet;
use App\Models\Story\StoryStoryline;
use App\Models\Story\StoryTrack;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;

class StoryService extends Service {
    /**********************************************************************************************

        LIBRARIES

    **********************************************************************************************/

    /**
     * Creates or edits a sprite set. New sets need a default sprite.
     *
     * @param StorySpriteSet|null $set
     * @param array               $data
     * @param User                $user
     *
     * @return bool|StorySpriteSet
     */
    public function saveSpriteSet($set, $data, $user) {
        return $this->change($user, $set ? 'Updated Sprite Set' : 'Created Sprite Set', function () use ($set, $data) {
            if (!Character::where('id', $data['character_id'])->exists() && $set?->character_id != $data['character_id']) {
                throw new \Exception('That character doesn\'t exist.');
            }
            $fields = ['character_id' => $data['character_id'], 'name' => $data['name'], 'color' => $data['color']];

            if ($set) {
                $set->update($fields);
            } else {
                $set = StorySpriteSet::create($fields);
                $this->addSprite($set, 'Default', $data['image'], true);
            }

            return $set;
        });
    }

    /**
     * Adds a sprite to a set, or edits one.
     *
     * @param StorySpriteSet   $set
     * @param StorySprite|null $sprite
     * @param array            $data
     * @param User             $user
     *
     * @return bool|StorySprite
     */
    public function saveSprite($set, $sprite, $data, $user) {
        return $this->change($user, $sprite ? 'Updated Sprite' : 'Added Sprite', function () use ($set, $sprite, $data) {
            if (!$sprite) {
                return $this->addSprite($set, $data['name'], $data['image']);
            }

            $sprite->update(['name' => $data['name']]);
            if (isset($data['image'])) {
                $this->storeImage($sprite, $data['image']);
            }
            if (!empty($data['is_default'])) {
                StorySprite::where('sprite_set_id', $set->id)->update(['is_default' => 0]);
                $sprite->update(['is_default' => 1]);
            }

            return $sprite;
        });
    }

    /**
     * Creates or edits a background.
     *
     * @param StoryBackground|null $background
     * @param array                $data
     * @param User                 $user
     *
     * @return bool|StoryBackground
     */
    public function saveBackground($background, $data, $user) {
        return $this->change($user, $background ? 'Updated Story Background' : 'Added Story Background', function () use ($background, $data) {
            $fields = ['name' => $data['name'], 'credit' => $data['credit'] ?? null];
            if ($background) {
                $background->update($fields);
            } else {
                $background = StoryBackground::create($fields + ['image_hash' => '', 'image_extension' => '']);
            }
            if (isset($data['image'])) {
                $this->storeImage($background, $data['image']);
            }

            return $background;
        });
    }

    /**
     * Creates or edits a track: music, or a short sound.
     *
     * @param StoryTrack|null $track
     * @param array           $data
     * @param User            $user
     *
     * @return bool|StoryTrack
     */
    public function saveTrack($track, $data, $user) {
        return $this->change($user, $track ? 'Updated Story Track' : 'Added Story Track', function () use ($track, $data) {
            $fields = ['name' => $data['name'], 'credit' => $data['credit'] ?? null, 'volume' => $data['volume']];
            if ($track) {
                // Pages pick music and sounds separately, so the type can't change once it's made
                $track->update($fields);
            } else {
                $track = StoryTrack::create($fields + ['type' => $data['type'], 'file_hash' => '', 'file_extension' => '']);
            }

            if (isset($data['file'])) {
                $old = $track->file_hash ? $track->fileName : null;
                $extension = strtolower($data['file']->getClientOriginalExtension());
                $track->update(['file_hash' => randomString(10), 'file_extension' => $extension]);
                $this->storeFile($data['file'], public_path('audio/story'), $track->fileName, $old);
            }

            return $track;
        });
    }

    /**
     * Creates or edits an effect. Uploaded images have the type "image", and the rest are built-in effects.
     *
     * @param StoryEffect|null $effect
     * @param array            $data
     * @param User             $user
     *
     * @return bool|StoryEffect
     */
    public function saveEffect($effect, $data, $user) {
        return $this->change($user, $effect ? 'Updated Story Effect' : 'Added Story Effect', function () use ($effect, $data) {
            $type = $effect?->type ?? $data['type'];
            if ($type == 'image' && !isset($data['image']) && !$effect) {
                throw new \Exception('Please choose an image for this effect.');
            }

            $fields = [
                'name'    => $data['name'],
                'motion'  => $data['motion'] ?? 'still',
                'color'   => $data['color'] ?? '#ffffff',
                'amount'  => $data['amount'],
                'speed'   => $data['speed'],
                'opacity' => $data['opacity'],
            ];
            $effect ? $effect->update($fields) : $effect = StoryEffect::create($fields + ['type' => $type]);
            if ($type == 'image' && isset($data['image'])) {
                $this->storeImage($effect, $data['image']);
            }

            return $effect;
        });
    }

    /**
     * Deletes something from the libraries, unless a page uses it.
     *
     * @param \App\Models\Model $model
     * @param User              $user
     *
     * @return bool
     */
    public function deleteFromLibrary($model, $user) {
        return $this->change($user, 'Deleted from Story Library', function () use ($model) {
            if ($model instanceof StorySprite && $model->is_default) {
                throw new \Exception('Every set needs a default sprite. Make another sprite the default first.');
            }
            if ($pages = $this->pagesUsing($model)) {
                throw new \Exception('"'.$model->name.'" is still used on '.implode(', ', $pages).'. Change those pages first.');
            }

            $files = $model instanceof StorySpriteSet ? $model->sprites()->get()->all() : [$model];
            $name = $model->name;
            $model->delete();
            foreach ($files as $file) {
                $this->removeFile($file instanceof StoryTrack ? public_path('audio/story/'.$file->fileName) : $file->imagePath.'/'.$file->imageFileName);
            }

            return $name;
        });
    }

    /**********************************************************************************************

        STORYLINES

    **********************************************************************************************/

    /**
     * Creates or edits a storyline and its points.
     *
     * @param StoryStoryline|null $storyline
     * @param array               $data
     * @param User                $user
     *
     * @return bool|StoryStoryline
     */
    public function saveStoryline($storyline, $data, $user) {
        return $this->change($user, $storyline ? 'Updated Storyline' : 'Created Storyline', function () use ($storyline, $data) {
            $fields = [
                'name'               => $data['name'],
                'summary'            => $data['summary'] ?? null,
                'description'        => $data['description'] ?? null,
                'parsed_description' => !empty($data['description']) ? parse($data['description']) : null,
            ];

            if ($storyline) {
                $storyline->update($fields);
                $this->savePoints($storyline, $data['points'] ?? []);
            } else {
                $storyline = StoryStoryline::create($fields + ['is_published' => 0, 'sort' => StoryStoryline::max('sort') + 1]);
                // Something to start writing in
                $chapter = StoryChapter::create(['storyline_id' => $storyline->id, 'name' => 'Chapter 1', 'sort' => 0]);
                $route = StoryRoute::create(['chapter_id' => $chapter->id, 'name' => 'Main', 'sort' => 0]);
                StoryEpisode::create(['route_id' => $route->id, 'name' => 'Episode 1', 'sort' => 0, 'is_published' => 0]);
            }
            (new PrerequisiteService)->save($storyline, $data['prerequisites'] ?? []);
            $this->saveOptionalImage($storyline, $data);

            return $storyline;
        });
    }

    /**
     * Publishes or hides a storyline. It has to pass the story check first.
     *
     * @param StoryStoryline $storyline
     * @param bool           $isPublished
     * @param User           $user
     *
     * @return bool|StoryStoryline
     */
    public function publishStoryline($storyline, $isPublished, $user) {
        return $this->change($user, $isPublished ? 'Published Storyline' : 'Hid Storyline', function () use ($storyline, $isPublished) {
            if ($isPublished && $this->check($storyline)['errors']) {
                throw new \Exception('Please fix the problems in the story check before publishing.');
            }
            $storyline->update(['is_published' => $isPublished]);

            return $storyline;
        });
    }

    /**
     * Deletes a storyline that nobody has played.
     *
     * @param StoryStoryline $storyline
     * @param User           $user
     *
     * @return bool
     */
    public function deleteStoryline($storyline, $user) {
        return $this->change($user, 'Deleted Storyline', function () use ($storyline) {
            if ($storyline->playthroughs()->exists()) {
                throw new \Exception('Players have progress in this storyline, so it can\'t be deleted. You can hide it instead.');
            }
            (new PrerequisiteService)->checkUnused('Storyline', $storyline->id);
            foreach ($storyline->endings as $ending) {
                $this->checkUnclaimed($ending);
            }

            $images = collect($storyline->endings)->push($storyline)->filter(fn ($model) => $model->image_hash)->map(fn ($model) => $model->imagePath.'/'.$model->imageFileName)->all();
            $name = $storyline->name;
            $storyline->prerequisites()->delete();
            $storyline->delete();
            array_map([$this, 'removeFile'], $images);

            return $name;
        });
    }

    /**********************************************************************************************

        CHAPTERS, ROUTES, EPISODES AND ENDINGS

    **********************************************************************************************/

    /**
     * Adds a chapter, route, episode or ending to the end of its list.
     *
     * @param string $type
     * @param int    $parentId
     * @param string $name
     * @param User   $user
     *
     * @return \App\Models\Model|bool
     */
    public function addPart($type, $parentId, $name, $user) {
        return $this->change($user, 'Added Story '.ucfirst($type), function () use ($type, $parentId, $name) {
            [$class, $key, $parentClass] = self::PARTS[$type];
            $parentClass::findOrFail($parentId);
            $part = $class::create([$key => $parentId, 'name' => $name, 'sort' => ($class::where($key, $parentId)->max('sort') ?? -1) + 1]);
            if ($type == 'chapters') {
                StoryRoute::create(['chapter_id' => $part->id, 'name' => 'Main', 'sort' => 0]);
            }

            return $part;
        });
    }

    /**
     * Renames a chapter, route or episode, and publishes or hides episodes.
     *
     * @param string            $type
     * @param \App\Models\Model $part
     * @param array             $data
     * @param User              $user
     *
     * @return \App\Models\Model|bool
     */
    public function updatePart($type, $part, $data, $user) {
        return $this->change($user, 'Updated Story '.ucfirst($type), function () use ($type, $part, $data) {
            $fields = ['name' => $data['name']];
            if ($type == 'episodes') {
                $fields['is_published'] = !empty($data['is_published']);
                if ($fields['is_published'] && !$part->pages()->exists()) {
                    throw new \Exception('Add at least one page before publishing this episode.');
                }
            }
            $part->update($fields);

            return $part;
        });
    }

    /**
     * Saves a new order for storylines, or for one parent's chapters, routes, episodes, pages or endings.
     *
     * @param string $type
     * @param array  $ids
     * @param User   $user
     *
     * @return bool
     */
    public function sort($type, $ids, $user) {
        return (bool) $this->change($user, 'Sorted Story '.ucfirst($type), function () use ($type, $ids) {
            [$class, $key] = $type == 'storylines' ? [StoryStoryline::class, null] : self::PARTS[$type];
            $parts = $class::whereIn('id', $ids)->get();
            if ($parts->count() != count(array_unique($ids)) || ($key && $parts->pluck($key)->unique()->count() != 1)) {
                throw new \Exception('This list has changed since you opened it. Please refresh and try again.');
            }
            foreach (array_values($ids) as $sort => $id) {
                $class::where('id', $id)->update(['sort' => $sort]);
            }

            return 'New order';
        });
    }

    /**
     * Deletes a chapter, route, episode or ending, unless players or other parts of the story depend on it.
     *
     * @param string            $type
     * @param \App\Models\Model $part
     * @param User              $user
     *
     * @return bool
     */
    public function deletePart($type, $part, $user) {
        return $this->change($user, 'Deleted Story '.ucfirst($type), function () use ($type, $part) {
            $image = null;
            if ($type == 'endings') {
                $this->checkUnclaimed($part);
                $this->checkNotTargeted(['ending' => [$part->id]]);
                if (StoryPlaythrough::where('ending_id', $part->id)->exists()) {
                    throw new \Exception('Players have already reached this ending, so it can\'t be deleted.');
                }
                $image = $part->image_hash ? $part->imagePath.'/'.$part->imageFileName : null;
            } else {
                $routes = $type == 'chapters' ? $part->routes()->pluck('id')->all() : ($type == 'routes' ? [$part->id] : []);
                $episodes = $type == 'episodes' ? [$part->id] : StoryEpisode::whereIn('route_id', $routes)->pluck('id')->all();
                $pages = StoryPage::whereIn('episode_id', $episodes)->pluck('id')->all();

                if ($type == 'routes' && StoryRoute::where('chapter_id', $part->chapter_id)->count() == 1) {
                    throw new \Exception('Every chapter needs at least one route.');
                }
                $players = StoryPlaythrough::where('status', 'active')->where(function ($query) use ($routes, $episodes, $pages) {
                    $query->whereIn('page_id', $pages)
                        ->orWhere(fn ($query) => $query->whereIn('waiting_type', ['episode', 'after_episode'])->whereIn('waiting_id', $episodes))
                        ->orWhere(fn ($query) => $query->where('waiting_type', 'route')->whereIn('waiting_id', $routes));
                })->count();
                if ($players) {
                    throw new \Exception($players.' '.($players == 1 ? 'player is' : 'players are').' in this part of the story right now, so it can\'t be deleted.');
                }
                // Links from inside the part go along with it
                $this->checkNotTargeted(['route' => $routes, 'episode' => $episodes], $routes, $pages);
            }

            $name = $part->name;
            $part->delete();
            if ($image) {
                $this->removeFile($image);
            }

            return $name;
        });
    }

    /**
     * Saves where a route leads once its last episode ends.
     *
     * @param StoryRoute $route
     * @param array      $exits
     * @param User       $user
     *
     * @return bool|StoryRoute
     */
    public function saveExits($route, $exits, $user) {
        return $this->change($user, 'Updated Story Exits', function () use ($route, $exits) {
            $points = $route->chapter->storyline->points()->pluck('id')->all();
            $route->exits()->delete();
            $sort = 0;
            foreach ($exits as $exit) {
                if (empty($exit['target'])) {
                    continue;
                }
                [$type, $id] = $this->readTarget($exit['target'], ['route', 'ending']);
                $this->checkForward($route, null, $type, $id);

                $pointId = !empty($exit['point_id']) ? (int) $exit['point_id'] : null;
                if ($pointId && !in_array($pointId, $points)) {
                    throw new \Exception('Those points don\'t belong to this storyline.');
                }
                StoryExit::create([
                    'route_id'    => $route->id,
                    'sort'        => $sort++,
                    'point_id'    => $pointId,
                    'operator'    => $pointId ? $exit['operator'] : null,
                    'value'       => $pointId ? (int) ($exit['value'] ?? 0) : null,
                    'target_type' => $type,
                    'target_id'   => $id,
                ]);
            }

            return $route;
        });
    }

    /**
     * Saves an ending and its rewards.
     *
     * @param StoryEnding $ending
     * @param array       $data
     * @param User        $user
     *
     * @return bool|StoryEnding
     */
    public function saveEnding($ending, $data, $user) {
        return $this->change($user, 'Updated Story Ending', function () use ($ending, $data) {
            $ending->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $this->saveOptionalImage($ending, $data);

            $ending->rewards()->delete();
            foreach ($data['rewardable_type'] ?? [] as $key => $type) {
                if (!$type || empty($data['rewardable_id'][$key])) {
                    continue;
                }
                $reward = $ending->rewards()->make(['rewardable_type' => $type, 'rewardable_id' => $data['rewardable_id'][$key], 'quantity' => max(1, (int) ($data['quantity'][$key] ?? 1))]);
                if (!$reward->reward) {
                    throw new \Exception('One of the rewards doesn\'t exist anymore.');
                }
                $reward->save();
            }

            return $ending;
        });
    }

    /**********************************************************************************************

        PAGES

    **********************************************************************************************/

    /**
     * Adds a page after another one, or at the end. It starts with the same background and sprites as the page before it.
     *
     * @param StoryEpisode   $episode
     * @param StoryPage|null $after
     * @param User           $user
     *
     * @return bool|StoryPage
     */
    public function addPage($episode, $after, $user) {
        return $this->change($user, 'Added Story Page', function () use ($episode, $after) {
            $pages = $episode->pages()->get();
            $after ??= $pages->last();
            $page = StoryPage::create(['episode_id' => $episode->id, 'background_id' => $after?->background_id, 'sort' => 0]);
            foreach ($after?->sprites ?? [] as $sprite) {
                // Animations play once per page, so they aren't carried over
                StoryPageSprite::create(['page_id' => $page->id, 'position' => $sprite->position, 'sprite_id' => $sprite->sprite_id, 'is_flipped' => $sprite->is_flipped]);
            }

            $position = $after ? $pages->search(fn ($other) => $other->id == $after->id) + 1 : 0;
            $ids = $pages->pluck('id')->all();
            array_splice($ids, $position, 0, [$page->id]);
            foreach ($ids as $sort => $id) {
                StoryPage::where('id', $id)->update(['sort' => $sort]);
            }

            return $page->fresh();
        });
    }

    /**
     * Saves a page and everything on it.
     *
     * @param StoryPage $page
     * @param array     $data
     * @param User      $user
     *
     * @return bool|StoryPage
     */
    public function savePage($page, $data, $user) {
        return $this->change($user, 'Updated Story Page', function () use ($page, $data) {
            $sprites = array_filter($data['sprites'] ?? [], fn ($sprite) => !empty($sprite['sprite_id']));
            $speaker = $data['speaker'] ?? null;
            if ($speaker && !isset($sprites[$speaker])) {
                throw new \Exception('There\'s no sprite on the '.$speaker.', so they can\'t be the one speaking.');
            }

            [$collectType, $collectId] = $this->readAsset($data['collect'] ?? null, true);
            $artPrompt = !empty($data['asks_art']) ? trim($data['art_prompt'] ?? '') : null;
            if ($artPrompt === '') {
                throw new \Exception('Please say what the player should draw.');
            }
            $choices = array_values(array_filter($data['choices'] ?? [], fn ($choice) => trim($choice['text'] ?? '') !== ''));
            if ($collectType && $choices) {
                throw new \Exception('A page can have something to collect or have choices, but not both. Put them on separate pages.');
            }
            if ($artPrompt && $choices) {
                throw new \Exception('A page can ask for art or have choices, but not both. Put them on separate pages.');
            }
            if (count($choices) > config('lorekeeper.story.max_choices')) {
                throw new \Exception('A page can have up to '.config('lorekeeper.story.max_choices').' choices.');
            }

            $musicAction = $data['music_action'] ?? null;
            if ($musicAction == 'begin' && !StoryTrack::where('type', 'music')->where('id', $data['music_id'] ?? null)->exists()) {
                throw new \Exception('Please choose which track begins.');
            }

            $page->update([
                'background_id'    => $data['background_id'] ?? null,
                'speaker'          => $speaker,
                'text'             => isset($data['text']) ? str_replace("\r\n", "\n", $data['text']) : null,
                'music_action'     => $musicAction,
                'music_id'         => $musicAction == 'begin' ? $data['music_id'] : null,
                'sound_id'         => $data['sound_id'] ?? null,
                'collect_type'     => $collectType,
                'collect_id'       => $collectId,
                'collect_quantity' => $collectType == 'Geno' ? 1 : max(1, (int) ($data['collect_quantity'] ?? 1)),
                'collect_once'     => $collectType == 'Geno' || ($collectType && !empty($data['collect_once'])),
                'art_prompt'       => $artPrompt,
            ]);

            $page->sprites()->delete();
            foreach ($sprites as $position => $sprite) {
                StoryPageSprite::create([
                    'page_id'    => $page->id,
                    'position'   => $position,
                    'sprite_id'  => $sprite['sprite_id'],
                    'animation'  => $sprite['animation'] ?? null,
                    'is_flipped' => !empty($sprite['is_flipped']),
                ]);
            }

            $page->effects()->delete();
            foreach ($data['effects'] ?? [] as $effectId => $change) {
                if ($change) {
                    StoryPageEffect::create(['page_id' => $page->id, 'effect_id' => $effectId, 'is_on' => $change == 'on']);
                }
            }

            $this->saveChoices($page, $choices);

            return $page;
        });
    }

    /**
     * Deletes a page. Players who are on it move to the next one.
     *
     * @param StoryPage $page
     * @param User      $user
     *
     * @return bool
     */
    public function deletePage($page, $user) {
        return $this->change($user, 'Deleted Story Page', function () use ($page) {
            $this->checkNotTargeted(['page' => [$page->id]]);
            if ($page->episode->is_published && $page->episode->pages()->count() == 1) {
                throw new \Exception('This is the only page in a published episode. Unpublish the episode first.');
            }

            $manager = new StoryManager;
            // Includes players who are waiting for staff to approve their art for this page
            $onPage = fn ($query) => $query->where('page_id', $page->id)->orWhere(fn ($query) => $query->where('waiting_type', 'art')->where('waiting_id', $page->id));
            foreach (StoryPlaythrough::where('status', 'active')->where($onPage)->lockForUpdate()->get() as $playthrough) {
                $manager->leaveDeletedPage($playthrough, $page);
            }
            ArtRequest::waiting('story')->where('target_id', $page->id)->delete();
            $page->delete();

            return 'A page in '.$page->episode->name;
        });
    }

    /**
     * Lists everywhere a choice or exit could lead, for a drop-down.
     *
     * @param StoryRoute     $route
     * @param StoryPage|null $page
     *
     * @return array
     */
    public function getTargets($route, $page = null) {
        $storyline = $route->chapter->storyline;
        $targets = [];

        if ($page) {
            foreach ($page->episode->pages()->get()->values() as $key => $other) {
                if ($this->isAfter($page, $other)) {
                    $targets['Later pages in this episode']['page:'.$other->id] = 'Page '.($key + 1).($other->text ? ': '.mb_strimwidth($other->text, 0, 50, '…') : '');
                }
            }
        }
        foreach ($storyline->chapters()->with('routes.episodes', 'routes.chapter')->get() as $chapter) {
            foreach ($chapter->routes as $other) {
                if ($this->isForward($route, $page, 'route', $other->id)) {
                    $targets['Routes']['route:'.$other->id] = $other->fullName;
                }
                foreach ($page ? $other->episodes : [] as $episode) {
                    if ($this->isForward($route, $page, 'episode', $episode->id)) {
                        $targets['Episodes']['episode:'.$episode->id] = $other->fullName.' / '.$episode->name;
                    }
                }
            }
        }
        foreach ($storyline->endings as $ending) {
            $targets['Endings']['ending:'.$ending->id] = $ending->name;
        }

        return $targets;
    }

    /**
     * Clears a player's unfinished playthrough. Ending rewards are tracked separately, so they can't be claimed again.
     *
     * @param StoryPlaythrough $playthrough
     * @param User             $user
     *
     * @return bool
     */
    public function resetPlaythrough($playthrough, $user) {
        return $this->change($user, 'Reset Story Progress', function () use ($playthrough) {
            $player = User::lockForUpdate()->find($playthrough->user_id);
            if ($playthrough->fresh()?->status != 'active') {
                throw new \Exception('This playthrough is already finished.');
            }
            $playthrough->delete();

            return $player->name.' in '.$playthrough->storyline->name;
        });
    }

    /**********************************************************************************************

        STORY CHECK

    **********************************************************************************************/

    /**
     * Looks through a storyline for anything that would trap or confuse players.
     * Errors stop it from being published, and warnings don't.
     *
     * @param StoryStoryline $storyline
     *
     * @return array
     */
    public function check($storyline) {
        $errors = $warnings = [];
        $chapters = $storyline->chapters()->with('routes.exits', 'routes.chapter', 'routes.episodes.pages.choices', 'routes.episodes.pages.sprites')->get();
        $routes = $chapters->flatMap->routes->keyBy('id');
        $episodes = $routes->flatMap->episodes->keyBy('id');
        $endings = $storyline->endings()->get()->keyBy('id');

        $first = $chapters->first()?->routes->first()?->episodes->first();
        if (!$first || !$first->pages->count() || !$first->is_published) {
            $errors[] = 'The first episode needs at least one page and has to be published, or players can\'t start.';
        }
        if (!$endings->count()) {
            $warnings[] = 'There are no endings yet, so players can\'t finish or earn rewards.';
        }

        // Every place in the story, and the places each one leads to
        $links = [];
        foreach ($routes as $route) {
            $isLastRule = false;
            foreach ($route->exits as $exit) {
                $isLastRule = $isLastRule || !$exit->point_id;
                if (!$this->isForward($route, null, $exit->target_type, $exit->target_id)) {
                    $errors[] = 'The end of "'.$route->fullName.'" leads to an earlier or missing part.';
                }
                $links['end:'.$route->id][] = $exit->target_type.':'.$exit->target_id;
            }
            if (!$isLastRule) {
                $warnings[] = '"'.$route->fullName.'" '.($route->exits->count() ? 'doesn\'t say where to go when none of its rules fit' : 'doesn\'t lead anywhere yet').'. Players who get to the end will see "To be continued".';
            }

            $routeEpisodes = $route->episodes->values();
            $links['route:'.$route->id][] = $routeEpisodes->count() ? 'episode:'.$routeEpisodes[0]->id : null;
            if (!$routeEpisodes->count()) {
                $warnings[] = '"'.$route->fullName.'" has no episodes.';
            }
            foreach ($routeEpisodes as $key => $episode) {
                $after = isset($routeEpisodes[$key + 1]) ? 'episode:'.$routeEpisodes[$key + 1]->id : 'end:'.$route->id;
                $pages = $episode->pages->values();
                if (!$episode->is_published) {
                    $warnings[] = '"'.$episode->name.'" in "'.$route->fullName.'" isn\'t published. Players who get there will see "To be continued".';
                }
                $links['episode:'.$episode->id][] = $pages->count() ? 'page:'.$pages[0]->id : null;

                foreach ($pages as $number => $page) {
                    $place = $episode->name.', page '.($number + 1);
                    $next = isset($pages[$number + 1]) ? 'page:'.$pages[$number + 1]->id : $after;
                    if (!$page->choices->count()) {
                        $links['page:'.$page->id][] = $next;
                    } elseif (!$page->choices->contains(fn ($choice) => $choice->isFree)) {
                        $errors[] = $place.': at least one choice needs to be open to everyone.';
                    }
                    foreach ($page->choices as $choice) {
                        if (!$this->isForward($route, $page, $choice->target_type, $choice->target_id)) {
                            $errors[] = $place.': the choice "'.$choice->text.'" leads to an earlier or missing part.';
                        }
                        if ($choice->give_type && !StoryManager::findAsset($choice->give_type, $choice->give_id)) {
                            $errors[] = $place.': the choice "'.$choice->text.'" asks for an item or currency that was deleted.';
                        }
                        $links['page:'.$page->id][] = $choice->target_type == 'next' ? $next : $choice->target_type.':'.$choice->target_id;
                    }
                    if ($page->collect_type && !StoryManager::findAsset($page->collect_type, $page->collect_id)) {
                        $errors[] = $place.': what players collect was deleted.';
                    }
                    if ($page->speaker && !$page->sprites->contains('position', $page->speaker)) {
                        $errors[] = $place.': the speaker isn\'t on the page.';
                    }
                    if (!$page->background_id) {
                        $warnings[] = $place.' has no background.';
                    }
                }
            }
        }

        // Walk through the story from the start. Meeting a place that's still being walked means the story loops.
        $state = [];
        $loops = [];
        $start = $chapters->first()?->routes->first();
        $stack = $start ? [['route:'.$start->id, 0]] : [];
        while ($stack) {
            [$place, $index] = array_pop($stack);
            $state[$place] = 1;
            $nexts = array_values(array_filter($links[$place] ?? []));
            if ($index >= count($nexts)) {
                $state[$place] = 2;
                continue;
            }
            $stack[] = [$place, $index + 1];
            $next = $nexts[$index];
            if (($state[$next] ?? 0) == 1) {
                $loops[$next] = true;
            } elseif (!isset($state[$next])) {
                $stack[] = [$next, 0];
            }
        }
        if ($loops) {
            $errors[] = 'Some routes lead back to each other, so players could go around in circles. Check where the routes in the same chapter lead.';
        }
        foreach ($endings as $ending) {
            if (!isset($state['ending:'.$ending->id])) {
                $warnings[] = 'Nothing leads to the ending "'.$ending->name.'".';
            }
        }
        foreach ($routes as $route) {
            if (!isset($state['route:'.$route->id]) && !$route->episodes->contains(fn ($episode) => isset($state['episode:'.$episode->id]))) {
                $warnings[] = 'Nothing leads to the route "'.$route->fullName.'".';
            }
        }

        return ['errors' => array_values(array_unique($errors)), 'warnings' => array_values(array_unique($warnings))];
    }

    /**
     * Runs a change, undoing all of it if any part fails.
     *
     * @param User     $user
     * @param string   $action
     * @param callable $change returns the thing that was changed
     *
     * @return mixed
     */
    private function change($user, $action, $change) {
        DB::beginTransaction();

        try {
            $result = $change();
            $name = is_object($result) ? ($result->name ?? 'a page') : $result;
            if (!$this->logAdminAction($user, $action, $action.': '.e($name))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($result);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Lists where something from the libraries is used.
     *
     * @param \App\Models\Model $model
     *
     * @return array
     */
    private function pagesUsing($model) {
        $query = StoryPage::with('episode.route.chapter.storyline');
        if ($model instanceof StoryBackground) {
            $query->where('background_id', $model->id);
        } elseif ($model instanceof StoryTrack) {
            $query->where(fn ($query) => $query->where('music_id', $model->id)->orWhere('sound_id', $model->id));
        } elseif ($model instanceof StoryEffect) {
            $query->whereHas('effects', fn ($query) => $query->where('effect_id', $model->id));
        } else {
            $ids = $model instanceof StorySpriteSet ? $model->sprites->pluck('id') : [$model->id];
            $query->whereHas('sprites', fn ($query) => $query->whereIn('sprite_id', $ids));
        }

        $places = $query->get()->map(fn ($page) => $page->episode->route->chapter->storyline->name.' > '.$page->episode->name)->unique()->values();

        return $places->count() > 5 ? $places->take(5)->push(($places->count() - 5).' more episodes')->all() : $places->all();
    }

    /**
     * @param StorySpriteSet                $set
     * @param string                        $name
     * @param \Illuminate\Http\UploadedFile $image
     * @param bool                          $isDefault
     *
     * @return StorySprite
     */
    private function addSprite($set, $name, $image, $isDefault = false) {
        $sprite = StorySprite::create(['sprite_set_id' => $set->id, 'name' => $name, 'is_default' => $isDefault, 'image_hash' => '', 'image_extension' => '']);
        $this->storeImage($sprite, $image);

        return $sprite;
    }

    /**
     * Saves an uploaded image under a new name, so browsers don't keep showing the old one.
     *
     * @param \App\Models\Model             $model
     * @param \Illuminate\Http\UploadedFile $image
     */
    private function storeImage($model, $image) {
        $old = $model->image_hash ? $model->imageFileName : null;
        $model->update(['image_hash' => randomString(10), 'image_extension' => $image->extension()]);
        $this->storeFile($image, $model->imagePath, $model->imageFileName, $old);
    }

    /**
     * @param \Illuminate\Http\UploadedFile $file
     * @param string                        $directory
     * @param string                        $name
     * @param string|null                   $old
     */
    private function storeFile($file, $directory, $name, $old) {
        if (!$this->handleImage($file, $directory, $name)) {
            throw new \Exception('The file couldn\'t be saved. Please try again.');
        }
        if ($old) {
            $this->removeFile($directory.'/'.$old);
        }
    }

    /**
     * @param string $path
     */
    private function removeFile($path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * Saves the list of points. Any left out are removed, unless the story uses them.
     *
     * @param StoryStoryline $storyline
     * @param array          $points
     */
    private function savePoints($storyline, $points) {
        $existing = $storyline->points()->get()->keyBy('id');
        $kept = [];
        foreach ($points as $point) {
            if (trim($point['name'] ?? '') === '') {
                continue;
            }
            $fields = ['name' => trim($point['name']), 'start' => (int) ($point['start'] ?? 0)];
            if (!empty($point['id']) && isset($existing[$point['id']])) {
                $existing[$point['id']]->update($fields);
                $kept[] = (int) $point['id'];
            } else {
                $kept[] = StoryPoint::create($fields + ['storyline_id' => $storyline->id])->id;
            }
        }

        foreach ($existing->whereNotIn('id', $kept) as $point) {
            $isUsed = StoryExit::where('point_id', $point->id)->exists()
                || StoryChoice::where('require_point_id', $point->id)->exists()
                || $this->choicesIn($storyline)->get()->contains(fn ($choice) => isset(($choice->points ?: [])[$point->id]));
            if ($isUsed) {
                throw new \Exception('The points "'.$point->name.'" are used by a choice or route, so they can\'t be removed yet.');
            }
            $point->delete();
        }
    }

    /**
     * @param StoryStoryline $storyline
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function choicesIn($storyline) {
        return StoryChoice::whereHas('page.episode.route.chapter', fn ($query) => $query->where('storyline_id', $storyline->id));
    }

    /**
     * Saves or removes an image that can be left empty.
     *
     * @param \App\Models\Model $model
     * @param array             $data
     */
    private function saveOptionalImage($model, $data) {
        if (isset($data['image'])) {
            $this->storeImage($model, $data['image']);
        } elseif (!empty($data['remove_image']) && $model->image_hash) {
            $path = $model->imagePath.'/'.$model->imageFileName;
            $model->update(['image_hash' => null, 'image_extension' => null]);
            $this->removeFile($path);
        }
    }

    /**
     * @param StoryEnding $ending
     */
    private function checkUnclaimed($ending) {
        if ($ending->claims()->exists()) {
            throw new \Exception('Players have already claimed the rewards for "'.$ending->name.'", so it can\'t be deleted.');
        }
    }

    /**
     * Stops something from being deleted while a choice or exit leads to it.
     *
     * @param array $targets    IDs by type
     * @param array $skipRoutes
     * @param array $skipPages
     */
    private function checkNotTargeted($targets, $skipRoutes = [], $skipPages = []) {
        foreach ($targets as $type => $ids) {
            $choice = StoryChoice::with('page.episode')->where('target_type', $type)->whereIn('target_id', $ids)->whereNotIn('page_id', $skipPages)->first();
            if ($choice) {
                throw new \Exception('The choice "'.$choice->text.'" in '.$choice->page->episode->name.' leads here. Change where it goes first.');
            }
            $exit = StoryExit::with('route.chapter')->where('target_type', $type)->whereIn('target_id', $ids)->whereNotIn('route_id', $skipRoutes)->first();
            if ($exit) {
                throw new \Exception('The route "'.$exit->route->fullName.'" leads here. Change where it goes first.');
            }
        }
    }

    /**
     * Replaces a page's choices.
     *
     * @param StoryPage $page
     * @param array     $choices
     */
    private function saveChoices($page, $choices) {
        $points = $page->episode->route->chapter->storyline->points()->pluck('id')->all();
        $kept = [];
        $isAnyFree = false;

        foreach ($choices as $sort => $data) {
            [$targetType, $targetId] = $this->readTarget(($data['target'] ?? null) ?: 'next', ['next', 'page', 'episode', 'route', 'ending']);
            $this->checkForward($page->episode->route, $page, $targetType, $targetId);
            [$giveType, $giveId] = $this->readAsset($data['give'] ?? null);
            $requirePoint = !empty($data['require_point_id']) ? (int) $data['require_point_id'] : null;
            $amounts = array_filter(array_map('intval', $data['points'] ?? []));
            if (array_diff(array_keys($amounts), $points) || ($requirePoint && !in_array($requirePoint, $points))) {
                throw new \Exception('Those points don\'t belong to this storyline.');
            }

            $fields = [
                'sort'             => $sort,
                'text'             => trim($data['text']),
                'target_type'      => $targetType,
                'target_id'        => $targetId,
                'points'           => $amounts,
                'give_type'        => $giveType,
                'give_id'          => $giveId,
                'give_quantity'    => max(1, (int) ($data['give_quantity'] ?? 1)),
                'require_point_id' => $requirePoint,
                'require_operator' => $requirePoint ? $data['require_operator'] : null,
                'require_value'    => $requirePoint ? (int) ($data['require_value'] ?? 0) : null,
            ];
            // Keep the same choice where we can, so it still works for a player who already has the page open
            $choice = !empty($data['id']) ? $page->choices()->find($data['id']) : null;
            $choice ? $choice->update($fields) : $choice = StoryChoice::create($fields + ['page_id' => $page->id]);
            $kept[] = $choice->id;
            $isAnyFree = $isAnyFree || $choice->isFree;
        }

        if ($choices && !$isAnyFree) {
            throw new \Exception('At least one choice needs to be open to everyone, with nothing to give and no points needed. Otherwise players could get stuck.');
        }
        StoryChoice::where('page_id', $page->id)->whereNotIn('id', $kept)->delete();
    }

    /**
     * Reads a choice from a list of items and currencies, such as "Item:3".
     *
     * @param string|null $value
     * @param bool        $allowGeno whether random Genos are on the list too
     *
     * @return array
     */
    private function readAsset($value, $allowGeno = false) {
        if (!$value) {
            return [null, null];
        }
        [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
        if (!in_array($type, $allowGeno ? ['Item', 'Currency', 'Geno'] : ['Item', 'Currency']) || !StoryManager::findAsset($type, $id)) {
            throw new \Exception('That item or currency doesn\'t exist anymore.');
        }

        return [$type, (int) $id];
    }

    /**
     * Reads where a choice or exit leads, such as "route:3".
     *
     * @param string $value
     * @param array  $types
     *
     * @return array
     */
    private function readTarget($value, $types) {
        [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
        if (!in_array($type, $types)) {
            throw new \Exception('Please choose where it leads.');
        }

        return [$type, $type == 'next' ? null : (int) $id];
    }

    /**
     * Makes sure a choice or exit only leads forward, within the same storyline.
     *
     * @param StoryRoute     $route
     * @param StoryPage|null $page  empty for a route's exits
     * @param string         $type
     * @param int|null       $id
     */
    private function checkForward($route, $page, $type, $id) {
        if (!$this->isForward($route, $page, $type, $id)) {
            throw new \Exception('Stories only move forward, so nothing can lead back to an earlier part or to another storyline.');
        }
    }

    /**
     * @param StoryRoute     $route
     * @param StoryPage|null $page
     * @param string         $type
     * @param int|null       $id
     *
     * @return bool
     */
    private function isForward($route, $page, $type, $id) {
        if ($type == 'next') {
            return true;
        }
        if ($type == 'ending') {
            return StoryEnding::where('id', $id)->where('storyline_id', $route->chapter->storyline_id)->exists();
        }
        if ($type == 'page') {
            $target = StoryPage::find($id);

            return $target && $page && $target->episode_id == $page->episode_id && $this->isAfter($page, $target);
        }

        $episode = $type == 'episode' ? StoryEpisode::find($id) : null;
        $targetRoute = $type == 'episode' ? $episode?->route : StoryRoute::find($id);
        if (!$targetRoute || $targetRoute->chapter->storyline_id != $route->chapter->storyline_id) {
            return false;
        }
        if ($targetRoute->id == $route->id) {
            return $episode && $page && $this->isAfter($page->episode, $episode);
        }

        // Other routes in the same chapter are side by side, so either can lead to the other. The story check looks for loops.
        return $targetRoute->chapter_id == $route->chapter_id || $this->isAfter($route->chapter, $targetRoute->chapter);
    }

    /**
     * Checks whether the second of two neighbors comes after the first.
     *
     * @param \App\Models\Model $first
     * @param \App\Models\Model $second
     *
     * @return bool
     */
    private function isAfter($first, $second) {
        return [$second->sort, $second->id] > [$first->sort, $first->id];
    }
    /*
    |--------------------------------------------------------------------------
    | Story Service
    |--------------------------------------------------------------------------
    |
    | Handles everything staff make for Story Mode: the art, music and effects
    | libraries, and storylines with their chapters, routes, episodes and pages.
    |
    */

    /**
     * The parts that make up a storyline: their model, the column that holds their parent, and their parent's model.
     */
    public const PARTS = [
        'chapters' => [StoryChapter::class, 'storyline_id', StoryStoryline::class],
        'endings'  => [StoryEnding::class, 'storyline_id', StoryStoryline::class],
        'routes'   => [StoryRoute::class, 'chapter_id', StoryChapter::class],
        'episodes' => [StoryEpisode::class, 'route_id', StoryRoute::class],
        'pages'    => [StoryPage::class, 'episode_id', StoryEpisode::class],
    ];
}
