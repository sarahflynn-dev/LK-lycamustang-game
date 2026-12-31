<?php

namespace App\Services;

use App\Models\Gallery\GallerySubmission;
use App\Models\Horse\HorseActivityLog;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Patrol\PatrolRun;
use App\Models\Story\StoryPlaythrough;

class GettingStarted {
    /*
    |--------------------------------------------------------------------------
    | Getting Started
    |--------------------------------------------------------------------------
    |
    | The first things for a new player to try, listed on Home until they've
    | done them all or hide the list. Nothing is given for them.
    |
    */

    /**
     * Lists the steps and whether a user has done each one.
     *
     * @param \App\Models\User\User $user
     *
     * @return \Illuminate\Support\Collection|null null once it's hidden or finished
     */
    public static function steps($user) {
        if ($user->settings?->hide_getting_started) {
            return null;
        }
        $groupHorses = Mustang::groupHorse()->pluck('id')->all();
        $isStarted = StoryPlaythrough::where('user_id', $user->id)->exists();

        $steps = collect([
            ['title' => 'Start Story Mode', 'text' => 'Your first Geno comes from the story.', 'url' => 'story', 'done' => $isStarted],
            ['title' => 'Send a Group Horse on patrol', 'text' => 'Anyone can use the Group Horses, any time.', 'url' => 'patrols', 'done' => PatrolRun::where('user_id', $user->id)->get()->contains(fn ($run) => (bool) array_intersect($run->mustang_ids, $groupHorses))],
            ['title' => 'Draw a Handler with a Group Horse', 'text' => 'Create a Handler first, then add both to your gallery piece.', 'url' => 'gallery', 'done' => GallerySubmission::where('user_id', $user->id)->whereNotIn('status', ['Draft', 'Rejected'])->whereHas('handlers')->whereHas('mustangs', fn ($query) => $query->whereIn('mustang_id', $groupHorses))->exists()],
            ['title' => 'Design your first Geno', 'text' => 'Send in your art of it. Once staff approve it, it\'s a mustang.', 'url' => 'imports/new', 'done' => $user->mustangs()->groupHorse(false)->exists() || MustangDesignUpdate::where('user_id', $user->id)->whereIn('status', ['Pending', 'Approved'])->exists()],
            ['title' => 'Train your first mustang', 'text' => 'You\'ll find care and training with your herd.', 'url' => 'mustangs', 'done' => HorseActivityLog::where('user_id', $user->id)->where('type', 'train')->exists()],
        ]);

        return $steps->every('done') ? null : $steps;
    }
}
