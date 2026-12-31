<?php

namespace App\Http\Controllers;

use App\Models\ArtRequest;
use App\Models\Story\StoryEndingClaim;
use App\Models\Story\StoryPage;
use App\Models\Story\StoryPlaythrough;
use App\Models\Story\StoryStoryline;
use App\Services\ArtRequestService;
use App\Services\StoryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StoryController extends Controller {
    /**
     * Shows the storylines players can read.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(StoryManager $manager) {
        $storylines = StoryStoryline::where('is_published', 1)->with('endings', 'prerequisites')->orderBy('sort')->orderBy('id')->get();

        return view('story.index', [
            'storylines' => $storylines,
            'locked'     => $storylines->filter(fn ($storyline) => $manager->isLocked($storyline, Auth::user()))->pluck('id')->all(),
            'active'     => StoryPlaythrough::where('user_id', Auth::user()->id)->where('status', 'active')->pluck('storyline_id')->all(),
            'found'      => StoryEndingClaim::where('user_id', Auth::user()->id)->pluck('ending_id')->all(),
        ]);
    }

    /**
     * Shows a storyline with the endings the user has found.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getStoryline(StoryManager $manager, $id) {
        $storyline = $this->findStoryline($id);
        $pages = StoryPage::with('background', 'music', 'sound')->whereHas('episode', fn ($query) => $query->where('is_published', 1)->whereHas('route.chapter', fn ($query) => $query->where('storyline_id', $storyline->id)))->get();

        return view('story.storyline', [
            'storyline' => $storyline->load('endings'),
            'isPlaying' => (bool) $manager->getActive($storyline, Auth::user()),
            'isLocked'  => $manager->isLocked($storyline, Auth::user()),
            'claims'    => StoryEndingClaim::where('user_id', Auth::user()->id)->whereIn('ending_id', $storyline->endings->pluck('id'))->get()->keyBy('ending_id'),
            'credits'   => $pages->flatMap(fn ($page) => [$page->background, $page->music, $page->sound])->filter(fn ($credited) => $credited?->credit)
                ->map(fn ($credited) => $credited->name.': '.$credited->credit)->unique()->sort()->values(),
        ]);
    }

    /**
     * Shows the player screen. Nothing starts until the user presses the button on it.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPlay(StoryManager $manager, $id) {
        $storyline = $this->findStoryline($id);
        if ($manager->isLocked($storyline, Auth::user())) {
            return redirect()->to($storyline->url);
        }

        return view('story.play', ['storyline' => $storyline, 'isPlaying' => (bool) $manager->getActive($storyline, Auth::user())]);
    }

    /**
     * Starts the storyline, or picks up where the user left off.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postPlay(StoryManager $manager, $id) {
        $playthrough = $manager->start($this->findStoryline($id), Auth::user());

        return $this->sendState($manager, $playthrough ? $manager->resume($playthrough) : false);
    }

    /**
     * Makes the user's next move.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postAdvance(Request $request, StoryManager $manager, $id) {
        $data = $request->validate(['playthrough' => 'required|integer', 'version' => 'required|integer', 'choice' => 'nullable|integer']);
        $playthrough = StoryPlaythrough::where('user_id', Auth::user()->id)->where('storyline_id', $this->findStoryline($id)->id)->find($data['playthrough']);
        if (!$playthrough) {
            return response()->json(['error' => 'This playthrough was reset. Please refresh the page to start again.'], 422);
        }

        return $this->sendState($manager, $manager->advance($playthrough, $data['version'], $data['choice'] ?? null));
    }

    /**
     * Gets what the user has read so far.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLog(StoryManager $manager, $id) {
        $playthrough = $manager->getActive($this->findStoryline($id), Auth::user());

        return response()->json($playthrough ? $manager->getLog($playthrough) : []);
    }

    /**
     * Sends staff the piece of art the story is waiting for.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postArt(Request $request, StoryManager $manager, ArtRequestService $service, $id) {
        $data = $request->validate(['piece' => 'required|integer']);
        $playthrough = $manager->getActive($this->findStoryline($id), Auth::user());
        if (!$playthrough || !$service->requestStory($playthrough, $data['piece'], Auth::user())) {
            return response()->json(['error' => $service->errors()->first() ?: 'This playthrough was reset. Please refresh the page to start again.'], 422);
        }

        return $this->sendState($manager, $playthrough->fresh());
    }

    /**
     * Takes the piece back, so the user can link another.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function postCancelArt(StoryManager $manager, ArtRequestService $service, $id) {
        $playthrough = $manager->getActive($this->findStoryline($id), Auth::user());
        if (!$playthrough) {
            return response()->json(['error' => 'This playthrough was reset. Please refresh the page to start again.'], 422);
        }
        if ($playthrough->waiting_type == 'art' && $request = ArtRequest::waiting('story')->where('user_id', Auth::user()->id)->where('target_id', $playthrough->waiting_id)->first()) {
            $service->cancel($request->id, Auth::user());
        }

        // Staff may have answered in the meantime
        return $this->sendState($manager, $manager->resume($playthrough));
    }

    /**
     * Sends the player screen what to show next.
     *
     * @param StoryManager          $manager
     * @param bool|StoryPlaythrough $playthrough
     *
     * @return \Illuminate\Http\JsonResponse
     */
    private function sendState($manager, $playthrough) {
        if (!$playthrough) {
            return response()->json(['error' => $manager->errors()->first('error')], 422);
        }

        return response()->json(['playthrough' => $playthrough->id] + $manager->getState($playthrough));
    }

    /**
     * @param int $id
     *
     * @return StoryStoryline
     */
    private function findStoryline($id) {
        return StoryStoryline::where('is_published', 1)->findOrFail($id);
    }
}
