<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Facades\Settings;
use App\Helpers\Game;
use App\Helpers\Genetics;
use App\Models\Gallery\GallerySubmission;
use App\Models\Sighting\Sighting;
use App\Models\Sighting\SightingAttempt;
use App\Models\Sighting\SightingClaim;
use App\Models\Species\Species;
use App\Models\User\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SightingService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Sighting Service
    |--------------------------------------------------------------------------
    |
    | Handles wild mustang sightings: the staff side (adding, releasing, handing
    | over) and the player side (chasing and catching).
    |
    | Wherever both a user and a sighting are locked, the user is locked first.
    |
    */

    /**********************************************************************************************

        CHASES

    **********************************************************************************************/

    /**
     * Gets when a user may start another chase, or null if they may now.
     *
     * @param User $user
     *
     * @return \Carbon\Carbon|null
     */
    public function getCooldown($user) {
        $minutes = Game::setting('sighting_cooldown');
        $last = SightingAttempt::where('user_id', $user->id)->where('status', 'failed')
            // Staff can reset the user's cooldowns
            ->when($user->settings?->cooldowns_reset_at, fn ($query, $reset) => $query->where('ended_at', '>', $reset))
            ->orderByDesc('ended_at')->first();
        $end = $last?->ended_at?->copy()->addMinutes($minutes);

        return $end && $end->isFuture() ? $end : null;
    }

    /**
     * Gets the chase a user is in the middle of, if any.
     *
     * @param User $user
     *
     * @return SightingAttempt|null
     */
    public function getActiveAttempt($user) {
        return SightingAttempt::with('sighting')->where('user_id', $user->id)->where('status', 'active')->first();
    }

    /**
     * Starts a chase.
     *
     * @param Sighting $sighting
     * @param User     $user
     *
     * @return bool|SightingAttempt
     */
    public function startChase($sighting, $user) {
        DB::beginTransaction();

        try {
            // Holding the user's row means two requests at once can't start two chases
            User::where('id', $user->id)->lockForUpdate()->first();
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();

            if (!$sighting || $sighting->status != 'active') {
                throw new \Exception('This mustang is no longer in the area.');
            }
            if ($this->getActiveAttempt($user)) {
                throw new \Exception('You are already chasing a mustang. Finish or call off that chase first.');
            }
            if ($this->getCooldown($user)) {
                throw new \Exception('You need to catch your breath before starting another chase.');
            }

            // A rarity draws from its own scenarios, or from all of them if it doesn't have enough
            $groups = config('lorekeeper.sightings.scenarios');
            $scenarios = array_keys($groups[strtolower($sighting->rarityName)] ?? []);
            if (count($scenarios) < $sighting->rolls) {
                $scenarios = array_merge(...array_values(array_map('array_keys', $groups)));
            }
            if (count($scenarios) < $sighting->rolls) {
                throw new \Exception('There are not enough scenarios set up for this rarity.');
            }

            $attempt = SightingAttempt::create([
                'sighting_id' => $sighting->id,
                'user_id'     => $user->id,
                'scenarios'   => array_slice(Arr::shuffle($scenarios), 0, $sighting->rolls),
            ]);

            return $this->commitReturn($attempt);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Makes a choice in a chase, and rolls for whether it works out.
     *
     * @param Sighting $sighting
     * @param User     $user
     * @param int      $step     the number of rolls the player had passed when they chose
     *
     * @return bool|string pass, fail, caught or lost
     */
    public function makeChoice($sighting, $user, $step) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();
            $attempt = SightingAttempt::where('sighting_id', $sighting->id)->where('user_id', $user->id)->orderByDesc('id')->lockForUpdate()->first();

            if ($attempt && $attempt->status == 'lost') {
                return $this->commitReturn('lost');
            }
            if (!$attempt || $attempt->status != 'active') {
                throw new \Exception('You are not chasing this mustang.');
            }
            // Stops a double click from being counted as the answer to the next situation too
            if ($attempt->rolls_passed != $step) {
                throw new \Exception('You have already made that choice.');
            }

            $chance = Game::setting('sighting_pass_chance');
            if (random_int(1, 100) > $chance) {
                $attempt->update(['status' => 'failed', 'ended_at' => now()]);

                return $this->commitReturn('fail');
            }

            $passed = $attempt->rolls_passed + 1;
            if ($passed < count($attempt->scenarios)) {
                $attempt->update(['rolls_passed' => $passed]);

                return $this->commitReturn('pass');
            }

            $attempt->update(['rolls_passed' => $passed, 'status' => 'caught', 'ended_at' => now()]);
            $sighting->update([
                'status'    => 'caught', 'user_id' => $user->id, 'caught_at' => now(),
                'claim_by'  => now()->addDays(Game::setting('sighting_claim_days')), 'warned_at' => null,
            ]);
            $this->endChases($sighting);

            return $this->commitReturn('caught');
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Calls off a chase. This counts as a failed attempt, so the cooldown applies.
     *
     * @param Sighting $sighting
     * @param User     $user
     *
     * @return bool
     */
    public function giveUp($sighting, $user) {
        return (bool) SightingAttempt::where('sighting_id', $sighting->id)->where('user_id', $user->id)->where('status', 'active')
            ->update(['status' => 'failed', 'ended_at' => now()]);
    }

    /**********************************************************************************************

        CLAIMS

    **********************************************************************************************/

    /**
     * Links one of the catcher's gallery pieces as claim art, for staff to approve.
     * A piece can only ever be linked once, even if the claim is rejected or the sighting deleted.
     *
     * @param Sighting $sighting
     * @param int      $submissionId
     * @param User     $user
     *
     * @return bool|SightingClaim
     */
    public function submitClaim($sighting, $submissionId, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();

            if (!$sighting || $sighting->status != 'caught' || $sighting->user_id != $user->id) {
                throw new \Exception('You can only claim a mustang you caught.');
            }
            if ($sighting->claim_by?->isPast() && (int) Settings::get('sighting_gallery_id')) {
                throw new \Exception('You\'re out of time to claim this mustang. It\'s on its way back to the wild.');
            }
            if (!(int) Settings::get('sighting_gallery_id')) {
                throw new \Exception('Staff haven\'t chosen a gallery for claim art yet, so sightings can\'t be claimed right now.');
            }
            if ($sighting->pendingClaim()->exists()) {
                throw new \Exception('Your claim on this mustang is already waiting for staff approval.');
            }
            $submission = GallerySubmission::sightingChoices($user)->where('id', $submissionId)->first();
            if (!$submission) {
                throw new \Exception('Choose one of your pieces from the claim art gallery that hasn\'t been used for a claim before.');
            }

            $claim = SightingClaim::create([
                'sighting_id'           => $sighting->id,
                'sighting_name'         => $sighting->name,
                'user_id'               => $user->id,
                'gallery_submission_id' => $submission->id,
            ]);

            return $this->commitReturn($claim);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $this->setError('error', 'That piece has already been used for a claim.');
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Approves a claim: the caught mustang becomes a Geno owned by the catcher.
     *
     * @param SightingClaim $claim
     * @param User          $staff
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    public function approveClaim($claim, $staff) {
        DB::beginTransaction();

        try {
            $claim = SightingClaim::where('id', $claim->id)->lockForUpdate()->first();
            if (!$claim || $claim->status != 'pending' || !$claim->sighting) {
                throw new \Exception('This claim is not waiting for approval.');
            }

            $mustang = $this->handOver($claim->sighting, $staff);
            if (!$mustang) {
                // handOver has already recorded why
                return $this->rollbackReturn(false);
            }
            $claim->update(['status' => 'approved', 'staff_id' => $staff->id]);

            Notifications::create('SIGHTING_CLAIM_APPROVED', $claim->user, [
                'sighting_id'   => $claim->sighting_id,
                'sighting_name' => e($claim->sighting_name),
            ]);
            if (!$this->logAdminAction($staff, 'Approved Sighting Claim', 'Approved '.$claim->user->displayName.'\'s claim on '.$claim->sighting->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($mustang);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Rejects a claim. The mustang stays caught, so the catcher can link a different piece;
     * the rejected piece can't be used again.
     *
     * @param SightingClaim $claim
     * @param string|null   $comments
     * @param User          $staff
     *
     * @return bool
     */
    public function rejectClaim($claim, $comments, $staff) {
        DB::beginTransaction();

        try {
            $claim = SightingClaim::where('id', $claim->id)->lockForUpdate()->first();
            if (!$claim || $claim->status != 'pending') {
                throw new \Exception('This claim is not waiting for approval.');
            }

            $comments = trim(strip_tags((string) $comments)) ?: null;
            $claim->update(['status' => 'rejected', 'staff_id' => $staff->id, 'staff_comments' => $comments]);

            // The clock stood still while the claim was waiting, so the player gets back the time they had left
            $sighting = Sighting::where('id', $claim->sighting_id)->lockForUpdate()->first();
            if ($sighting?->status == 'caught' && $sighting->claim_by) {
                $left = max(0, $claim->created_at->diffInSeconds($sighting->claim_by, false));
                $sighting->update(['claim_by' => now()->addSeconds($left)->max(now()->addDays(Game::setting('sighting_retry_days'))), 'warned_at' => null]);
            }

            Notifications::create('SIGHTING_CLAIM_REJECTED', $claim->user, [
                'sighting_id'    => $claim->sighting_id,
                'sighting_name'  => e($claim->sighting_name),
                'staff_comments' => $comments ? ': '.e($comments) : '',
            ]);
            if (!$this->logAdminAction($staff, 'Rejected Sighting Claim', 'Rejected '.$claim->user->displayName.'\'s claim on '.e($claim->sighting_name))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**********************************************************************************************

        STAFF

    **********************************************************************************************/

    /**
     * Adds a sighting to the pool.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool|Sighting
     */
    public function createSighting($data, $user) {
        DB::beginTransaction();

        try {
            $sighting = Sighting::create(Arr::except(Genetics::fill($data), ['image', 'remove_image']));
            $this->updateImage($sighting, $data);

            if (!$this->logAdminAction($user, 'Created Sighting', 'Created '.$sighting->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($sighting);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Edits a sighting.
     *
     * @param Sighting $sighting
     * @param array    $data
     * @param User     $user
     *
     * @return bool|Sighting
     */
    public function updateSighting($sighting, $data, $user) {
        DB::beginTransaction();

        try {
            if ($sighting->status == 'claimed') {
                throw new \Exception('This mustang has been handed over. Edit it from its own page instead.');
            }

            $sighting->update(Arr::except(Genetics::fill($data), ['image', 'remove_image']));
            $this->updateImage($sighting, $data);

            if (!$this->logAdminAction($user, 'Edited Sighting', 'Edited '.$sighting->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($sighting);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a sighting nobody has caught.
     *
     * @param Sighting $sighting
     * @param User     $user
     *
     * @return bool
     */
    public function deleteSighting($sighting, $user) {
        DB::beginTransaction();

        try {
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();
            if (!$sighting || !in_array($sighting->status, ['pool', 'active'])) {
                throw new \Exception('This mustang has been caught, so it can\'t be deleted.');
            }
            if (!$this->logAdminAction($user, 'Deleted Sighting', 'Deleted '.e($sighting->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            $sighting->attempts()->delete();
            $sighting->delete();
            DB::commit();
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());

            return $this->rollbackReturn(false);
        }

        $this->removeImage($sighting);

        return true;
    }

    /**
     * Moves sightings from the pool into the feed.
     *
     * @param int|null $count how many to pick at random; the weekly number if left out
     * @param int|null $id    release this one instead of picking
     *
     * @return int the number released
     */
    public function releaseSightings($count = null, $id = null) {
        $count ??= Game::setting('sightings_per_week');

        return DB::transaction(function () use ($count, $id) {
            $ids = $id ? [$id] : Sighting::where('status', 'pool')->inRandomOrder()->limit($count)->pluck('id');

            return Sighting::whereIn('id', $ids)->where('status', 'pool')->update(['status' => 'active', 'released_at' => now()]);
        });
    }

    /**
     * Returns caught mustangs whose players ran out of time, and reminds those who are nearly out.
     * Nothing happens while a claim is waiting for staff, or while there's no gallery to claim with.
     *
     * @return array how many were returned, and how many players were reminded
     */
    public function checkDeadlines() {
        if (!(int) Settings::get('sighting_gallery_id')) {
            return [0, 0];
        }

        $caught = fn () => Sighting::where('status', 'caught')->whereNotNull('claim_by')->whereDoesntHave('claims', fn ($query) => $query->where('status', 'pending'));
        $returned = 0;
        foreach ($caught()->where('claim_by', '<=', now())->pluck('id') as $id) {
            $returned += DB::transaction(function () use ($id, $caught) {
                // The player is locked first, as when they link their art, so neither can overtake the other
                User::where('id', Sighting::where('id', $id)->value('user_id'))->lockForUpdate()->first();
                $sighting = $caught()->where('claim_by', '<=', now())->where('id', $id)->lockForUpdate()->first();

                return $sighting && $this->returnToFeed($sighting, null) ? 1 : 0;
            });
        }

        $warned = 0;
        foreach ($caught()->whereNull('warned_at')->where('claim_by', '<=', now()->addDays(2))->with('user')->get() as $sighting) {
            $sighting->update(['warned_at' => now()]);
            if ($sighting->user) {
                Notifications::create('SIGHTING_DEADLINE', $sighting->user, [
                    'sighting_id'   => $sighting->id,
                    'sighting_name' => e($sighting->name),
                    'deadline'      => $sighting->claim_by->format('M j, g:i A T'),
                ]);
                $warned++;
            }
        }

        return [$returned, $warned];
    }

    /**
     * Takes a caught mustang back from a player who hasn't finalized their claim, and returns it to the feed.
     *
     * @param Sighting  $sighting
     * @param User|null $user     the staff member, or null when the player ran out of time
     *
     * @return bool
     */
    public function returnToFeed($sighting, $user) {
        DB::beginTransaction();

        try {
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();
            if (!$sighting || $sighting->status != 'caught') {
                throw new \Exception('This mustang is not waiting to be handed over.');
            }

            $catcher = $sighting->user;
            // A claim waiting for approval is closed; its piece stays used
            $sighting->claims()->where('status', 'pending')->update(['status' => 'rejected', 'staff_id' => $user?->id, 'staff_comments' => 'The mustang was returned to the wild.']);
            $sighting->update(['status' => 'active', 'user_id' => null, 'caught_at' => null, 'claim_by' => null, 'warned_at' => null, 'released_at' => now()]);

            if ($catcher && $catcher->id != $user?->id) {
                Notifications::create('SIGHTING_RETURNED', $catcher, [
                    'sighting_id'   => $sighting->id,
                    'sighting_name' => e($sighting->name),
                ]);
            }
            if ($user && !$this->logAdminAction($user, 'Returned Sighting', 'Returned '.$sighting->displayName.' to the feed')) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Gives a caught mustang to the player who caught it, as a Geno. Runs inside approveClaim's transaction.
     *
     * @param Sighting $sighting
     * @param User     $user
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    private function handOver($sighting, $user) {
        DB::beginTransaction();

        try {
            $sighting = Sighting::where('id', $sighting->id)->lockForUpdate()->first();
            if (!$sighting || $sighting->status != 'caught') {
                throw new \Exception('This mustang is not waiting to be handed over.');
            }

            $data = Arr::only($sighting->toArray(), ['name', 'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly']) + [
                // These are set by name, so they're skipped if staff haven't made a matching species
                'species_id'      => Species::where('name', $sighting->breed)->value('id'),
                'user_id'         => $sighting->user_id,
                'description'     => $sighting->description,
                'is_visible'      => 1,
                'is_giftable'     => 1,
                'is_tradeable'    => 1,
                'is_sellable'     => 1,
                'artist_id'       => [], 'artist_url' => [],
                'designer_id'     => [], 'designer_url' => [],
                'feature_id'      => [], 'feature_data' => [],
            ];
            if ($sighting->image_hash) {
                $data['image'] = $data['thumbnail'] = $sighting->imagePath.'/'.$sighting->imageFileName;
                $data['extension'] = $data['fullsize_extension'] = $sighting->image_extension;
                $data['default_image'] = true; // Copies the image rather than moving it, so the sighting keeps its own
            }

            $manager = new MustangManager;
            if (!$mustang = $manager->createMustang($data, $user, true)) {
                throw new \Exception($manager->errors()->first() ?: 'Failed to create the Geno.');
            }
            $sighting->update(['status' => 'claimed', 'mustang_id' => $mustang->id]);

            return $this->commitReturn($mustang);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Ends every chase still in progress for a mustang that has been caught.
     *
     * @param Sighting $sighting
     */
    private function endChases($sighting) {
        $sighting->attempts()->where('status', 'active')->update(['status' => 'lost', 'ended_at' => now()]);
    }

    /**
     * Saves, replaces or removes a sighting's image.
     *
     * @param Sighting $sighting
     * @param array    $data
     */
    private function updateImage($sighting, $data) {
        if (!isset($data['image']) && !isset($data['remove_image'])) {
            return;
        }

        $this->removeImage($sighting);
        if (isset($data['image'])) {
            $sighting->update(['image_hash' => randomString(10), 'image_extension' => $data['image']->extension()]);
            if (!$this->handleImage($data['image'], $sighting->imagePath, $sighting->imageFileName)) {
                throw new \Exception('Failed to save the image.');
            }
        } else {
            $sighting->update(['image_hash' => null, 'image_extension' => null]);
        }
    }

    /**
     * Deletes a sighting's image file, if it has one.
     *
     * @param Sighting $sighting
     */
    private function removeImage($sighting) {
        if ($sighting->image_hash && file_exists($sighting->imagePath.'/'.$sighting->imageFileName)) {
            $this->deleteImage($sighting->imagePath, $sighting->imageFileName);
        }
    }
}
