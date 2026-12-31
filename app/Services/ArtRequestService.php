<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\ArtRequest;
use App\Models\Gallery\GallerySubmission;
use App\Models\Story\StoryPage;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;

class ArtRequestService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Art Request Service
    |--------------------------------------------------------------------------
    |
    | Handles art that staff approve before something opens: a user's Facility,
    | or the next part of a story. The user is always locked before the request.
    |
    */

    /**
     * Asks staff to open the user's Facility.
     *
     * @param array $data facility_name and facility_submission_id
     * @param User  $user
     *
     * @return ArtRequest|bool
     */
    public function requestFacility($data, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            if ($user->settings()->first()->has_facility) {
                throw new \Exception('Your Facility is already open.');
            }
            if (ArtRequest::waiting('facility')->where('user_id', $user->id)->exists()) {
                throw new \Exception('Your Facility is already waiting for staff approval.');
            }
            $details = (new UserService)->facilityDetails($data, $user);

            return $this->commitReturn(ArtRequest::create([
                'user_id'               => $user->id,
                'type'                  => 'facility',
                'gallery_submission_id' => $details['facility_submission_id'],
                'data'                  => ['facility_name' => $details['facility_name']],
            ]));
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sends staff the piece a story is waiting for.
     *
     * @param \App\Models\Story\StoryPlaythrough $playthrough
     * @param int                                $submissionId
     * @param User                               $user
     *
     * @return ArtRequest|bool
     */
    public function requestStory($playthrough, $submissionId, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $playthrough->refresh();
            $page = $playthrough->waiting_type == 'art' ? StoryPage::find($playthrough->waiting_id) : null;
            if ($playthrough->user_id != $user->id || !$page || !(new StoryManager)->needsArt($playthrough, $page)) {
                throw new \Exception('The story isn\'t waiting for art. Please refresh the page to carry on.');
            }
            if (ArtRequest::waiting('story')->where('user_id', $user->id)->where('target_id', $page->id)->exists()) {
                throw new \Exception('Your piece is already waiting for staff approval.');
            }
            if (!GallerySubmission::entryChoices($user)->where('id', $submissionId)->exists()) {
                throw new \Exception('Please pick one of your own gallery pieces.');
            }
            if (ArtRequest::where('type', 'story')->where('user_id', $user->id)->where('gallery_submission_id', $submissionId)->where('target_id', '!=', $page->id)->where('status', '!=', 'Rejected')->exists()) {
                throw new \Exception('You\'ve already used that piece in a story. Please pick another.');
            }

            return $this->commitReturn(ArtRequest::create([
                'user_id'               => $user->id,
                'type'                  => 'story',
                'target_id'             => $page->id,
                'gallery_submission_id' => $submissionId,
                'data'                  => ['storyline' => $playthrough->storyline->name, 'storyline_id' => $playthrough->storyline_id, 'prompt' => $page->art_prompt],
            ]));
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Takes back a request that staff haven't answered yet.
     *
     * @param int  $id
     * @param User $user
     *
     * @return bool
     */
    public function cancel($id, $user) {
        return (bool) ArtRequest::where('id', $id)->where('user_id', $user->id)->where('status', 'Pending')->delete();
    }

    /**
     * Approves a request, and opens what it was for.
     *
     * @param int         $id
     * @param string|null $comments
     * @param User        $staff
     *
     * @return bool
     */
    public function approve($id, $comments, $staff) {
        return $this->answer($id, $comments, $staff, true);
    }

    /**
     * Rejects a request. The user can send another.
     *
     * @param int         $id
     * @param string|null $comments
     * @param User        $staff
     *
     * @return bool
     */
    public function reject($id, $comments, $staff) {
        return $this->answer($id, $comments, $staff, false);
    }

    /**
     * Answers a request, tells the user, and logs it.
     *
     * @param int         $id
     * @param string|null $comments
     * @param User        $staff
     * @param bool        $isApproved
     *
     * @return bool
     */
    private function answer($id, $comments, $staff, $isApproved) {
        DB::beginTransaction();

        try {
            $userId = ArtRequest::where('id', $id)->value('user_id');
            $user = User::where('id', $userId)->lockForUpdate()->first();
            $request = ArtRequest::where('id', $id)->lockForUpdate()->first();
            if (!$request || !$user || $request->status != 'Pending') {
                throw new \Exception('This request is not waiting for approval.');
            }

            if ($isApproved) {
                $this->open($request, $user);
            }
            $comments = trim(strip_tags((string) $comments)) ?: null;
            $request->update(['status' => $isApproved ? 'Approved' : 'Rejected', 'staff_id' => $staff->id, 'staff_comments' => $comments]);

            Notifications::create(strtoupper($request->type).'_ART_'.($isApproved ? 'APPROVED' : 'REJECTED'), $user, [
                'title'          => e($request->title),
                'story_id'       => $request->data['storyline_id'] ?? '',
                'staff_comments' => $comments ? ': '.e($comments) : '',
            ]);
            if (!$this->logAdminAction($staff, ($isApproved ? 'Approved' : 'Rejected').' Art Request', ($isApproved ? 'Approved ' : 'Rejected ').$user->displayName.'\'s art for '.($request->type == 'facility' ? 'the Facility ' : 'the story ').e($request->title))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Opens what an approved request was for. A story carries on by itself the next time the user plays.
     *
     * @param ArtRequest $request
     * @param User       $user
     */
    private function open($request, $user) {
        if ($request->type != 'facility') {
            return;
        }

        $service = new UserService;
        if (!$service->updateFacility(true, $user, ['facility_name' => $request->data['facility_name'], 'facility_submission_id' => $request->gallery_submission_id])) {
            throw new \Exception($service->errors()->first());
        }
    }
}
