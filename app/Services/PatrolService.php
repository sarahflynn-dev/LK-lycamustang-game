<?php

namespace App\Services;

use App\Models\Horse\HorseState;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolEvent;
use App\Models\Patrol\PatrolRun;
use App\Models\WorldExpansion\Location;
use Illuminate\Support\Facades\DB;

class PatrolService extends XpService {
    /*
    |--------------------------------------------------------------------------
    | Patrol Service
    |--------------------------------------------------------------------------
    |
    | Handles the Trail Patrols and events that staff set up. Rewards are chosen
    | and checked as they are for levels; see XpService. Players' patrols are in
    | PatrolManager.
    |
    */

    /**
     * Creates or saves a patrol.
     *
     * @param Patrol                $patrol
     * @param array                 $data   already validated
     * @param \App\Models\User\User $user
     *
     * @return bool|Patrol
     */
    public function savePatrol($patrol, $data, $user) {
        DB::beginTransaction();

        try {
            if (!empty($data['location_id']) && !Location::where('id', $data['location_id'])->exists()) {
                throw new \Exception('That location doesn\'t exist any more.');
            }
            $isNew = !$patrol->exists;
            $patrol->fill([
                'name'         => $data['name'],
                'location_id'  => $data['location_id'] ?? null,
                'description'  => $data['description'] ?? null,
                'minutes'      => $data['minutes'],
                'energy'       => $data['energy'],
                'stat'         => $data['stat'] ?? null,
                'difficulty'   => $data['difficulty'] ?? 0,
                'event_chance' => $data['event_chance'],
                'rewards'      => $this->rewards($data['rewards'] ?? [], 'a successful patrol') ?: null,
                'fail_rewards' => $this->rewards($data['fail_rewards'] ?? [], 'an unsuccessful patrol') ?: null,
                'is_active'    => !empty($data['is_active']),
            ])->save();
            if (!$this->logAdminAction($user, ($isNew ? 'Created' : 'Edited').' Patrol', ($isNew ? 'Created ' : 'Edited ').e($patrol->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($patrol);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a patrol and its own events, unless a player is out on it.
     *
     * @param Patrol                $patrol
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deletePatrol($patrol, $user) {
        DB::beginTransaction();

        try {
            Patrol::where('id', $patrol->id)->lockForUpdate()->first();
            if (PatrolRun::where('patrol_id', $patrol->id)->whereNull('finished_at')->exists()) {
                throw new \Exception('Players still have this patrol out. Turn off Active, then delete it once they\'ve all finished.');
            }
            $patrol->events()->delete();
            $patrol->delete();
            if (!$this->logAdminAction($user, 'Deleted Patrol', 'Deleted '.e($patrol->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Creates or saves an event.
     *
     * @param PatrolEvent           $event
     * @param array                 $data  already validated
     * @param \App\Models\User\User $user
     *
     * @return bool|PatrolEvent
     */
    public function saveEvent($event, $data, $user) {
        DB::beginTransaction();

        try {
            $choices = [];
            foreach (array_slice($data['choices'] ?? [], 0, PatrolEvent::MAX_CHOICES) as $choice) {
                $name = trim((string) ($choice['name'] ?? ''));
                if ($name === '') {
                    // An unused choice is left blank. Anything else typed into it would be lost.
                    if (trim(($choice['pass_text'] ?? '').($choice['fail_text'] ?? '')) !== '' || !empty($choice['pass_rewards']) || !empty($choice['fail_rewards'])) {
                        throw new \Exception('One of the choices has text or rewards but no name.');
                    }
                    continue;
                }
                $stat = isset(HorseState::STATS[$choice['stat'] ?? '']) ? $choice['stat'] : null;
                $choices[] = [
                    'name'         => $name,
                    'stat'         => $stat,
                    'difficulty'   => $stat ? (int) ($choice['difficulty'] ?? 0) : 0,
                    'pass_text'    => trim((string) ($choice['pass_text'] ?? '')),
                    'fail_text'    => trim((string) ($choice['fail_text'] ?? '')),
                    'pass_rewards' => $this->rewards($choice['pass_rewards'] ?? [], '"'.$name.'"'),
                    'fail_rewards' => $this->rewards($choice['fail_rewards'] ?? [], '"'.$name.'"'),
                ];
            }
            if (count($choices) < 2) {
                throw new \Exception('An event needs at least 2 choices.');
            }

            $isNew = !$event->exists;
            $event->fill([
                'patrol_id' => $data['patrol_id'] ?? null,
                'name'      => $data['name'],
                'text'      => $data['text'],
                'choices'   => $choices,
                'is_active' => !empty($data['is_active']),
            ])->save();
            if (!$this->logAdminAction($user, ($isNew ? 'Created' : 'Edited').' Patrol Event', ($isNew ? 'Created ' : 'Edited ').e($event->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($event);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes an event. A patrol that already met it comes back without it.
     *
     * @param PatrolEvent           $event
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteEvent($event, $user) {
        $event->delete();

        return (bool) $this->logAdminAction($user, 'Deleted Patrol Event', 'Deleted '.e($event->name));
    }
}
