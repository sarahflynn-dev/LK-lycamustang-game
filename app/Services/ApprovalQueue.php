<?php

namespace App\Services;

use App\Facades\Settings;
use App\Models\ArtRequest;
use App\Models\Gallery\GallerySubmission;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangTransfer;
use App\Models\Report\Report;
use App\Models\Sighting\SightingClaim;
use App\Models\Submission\Submission;
use App\Models\Trade;

class ApprovalQueue {
    /*
    |--------------------------------------------------------------------------
    | Approval Queue
    |--------------------------------------------------------------------------
    |
    | Everything that waits for staff, in one list. The admin dashboard, the
    | sidebar's count, the Approval Queue page and staff alerts all read it.
    |
    */

    /**
     * The kinds of approval a staff member can answer.
     *
     * @param \App\Models\User\User $user
     *
     * @return \Illuminate\Support\Collection each kind's title, text, url, query, date column, and how to describe a row
     */
    public static function kinds($user) {
        $kinds = collect();
        $add = function ($key, $title, $text, $url, $query, $describe, $date = 'created_at') use ($kinds) {
            $kinds->put($key, compact('key', 'title', 'text', 'url', 'query', 'describe', 'date'));
        };

        if ($user->hasPower('manage_mustangs')) {
            $design = fn ($row) => [$row->registered_name ?: ($row->mustang?->fullName ?? 'Design #'.$row->id), $row->user, $row->url];
            $add('registrations', 'Mustang registrations', 'Design updates and new mustangs', 'admin/design-approvals/pending', MustangDesignUpdate::mustangs()->where('status', 'Pending')->with('user', 'mustang'), $design, 'submitted_at');
            $add('genos', 'Geno approvals', 'Genos submitted as designs', 'admin/geno-approvals/pending', MustangDesignUpdate::genos()->where('status', 'Pending')->with('user', 'mustang'), $design, 'submitted_at');
            $add('sightings', 'Sighting claims', 'Art for caught mustangs', 'admin/sightings/caught', SightingClaim::where('status', 'pending')->with('user'), fn ($row) => [$row->sighting_name, $row->user, url('admin/sightings/caught')]);
            if (Settings::get('open_transfers_queue')) {
                $add('transfers', 'Mustang transfers', 'Ownership changes to approve', 'admin/masterlist/transfers/incoming', MustangTransfer::active()->where('is_approved', 0)->with('sender', 'mustang'), fn ($row) => [$row->mustang?->fullName ?? 'Transfer #'.$row->id, $row->sender, url('admin/masterlist/transfers/incoming')]);
                $add('trades', 'Trades', 'Mustang and item trades', 'admin/masterlist/trades/incoming', Trade::where('status', 'Pending')->with('sender'), fn ($row) => ['Trade #'.$row->id, $row->sender, url('admin/masterlist/trades/incoming')]);
            }
        }

        if ($user->hasPower('manage_submissions')) {
            $entry = fn ($row) => [($row->mission?->name ?? 'Claim').' (#'.$row->id.')', $row->user, $row->adminUrl];
            $piece = fn ($row) => [$row->displayTitle, $row->user, $row->queueUrl];
            $add('missions', 'Mission entries', 'Entries for missions', 'admin/submissions/pending', Submission::where('status', 'Pending')->whereNotNull('mission_id')->with('user', 'mission'), $entry);
            $add('claims', 'Claims', 'Rewards claimed by members', 'admin/claims/pending', Submission::where('status', 'Pending')->whereNull('mission_id')->with('user'), $entry);
            if (Settings::get('gallery_submissions_require_approval')) {
                $add('gallery', 'Gallery submissions', 'Art and writing from members', 'admin/gallery/submissions/pending', GallerySubmission::collaboratorApproved()->where('status', 'Pending')->with('user'), $piece);
            }
            $add('xp', 'Gallery XP', 'Gallery pieces with XP to give', 'admin/gallery/xp/pending', GallerySubmission::awaitingXp()->with('user'), $piece);
            if (Settings::get('gallery_submissions_reward_currency')) {
                $add('gallery_rewards', 'Gallery rewards', 'Accepted gallery submissions to reward', 'admin/gallery/currency/pending', GallerySubmission::requiresAward()->where('is_valued', 0)->with('user'), $piece);
            }
            $request = fn ($row) => [$row->title, $row->user, url('admin/art-requests/'.$row->id)];
            $add('facilities', 'Facility openings', 'Facilities waiting to open', 'admin/art-requests?type=facility', ArtRequest::waiting('facility')->with('user'), $request);
            $add('stories', 'Story art', 'Art that lets a story go on', 'admin/art-requests?type=story', ArtRequest::waiting('story')->with('user'), $request);
        }

        if ($user->hasPower('manage_reports')) {
            $add('reports', 'Reports', 'Reports waiting for staff', 'admin/reports/pending', Report::where(function ($query) use ($user) {
                $query->where('status', 'Pending')->orWhere(fn ($query) => $query->where('status', 'Assigned')->where('staff_id', $user->id));
            })->with('user'), fn ($row) => ['Report #'.$row->id, $row->user, $row->adminUrl]);
        }

        return $kinds;
    }

    /**
     * Each kind with how many are waiting and since when. Those with something waiting come first, oldest first.
     *
     * @param \App\Models\User\User $user
     *
     * @return \Illuminate\Support\Collection
     */
    public static function summary($user) {
        return self::kinds($user)->map(fn ($kind) => $kind + [
            'count'  => (clone $kind['query'])->count(),
            'oldest' => (clone $kind['query'])->min($kind['date']),
        ])->sortBy(fn ($kind) => $kind['count'] ? ($kind['oldest'] ?? '9999') : 'z'.$kind['title']);
    }

    /**
     * Everything that's waiting, one row each, oldest first.
     *
     * @param \App\Models\User\User $user
     * @param string|null           $only one kind's key
     *
     * @return \Illuminate\Support\Collection
     */
    public static function items($user, $only = null) {
        return self::kinds($user)->when($only, fn ($kinds) => $kinds->only([$only]))->flatMap(fn ($kind) => $kind['query']->get()->map(function ($row) use ($kind) {
            [$title, $owner, $url] = $kind['describe']($row);

            return ['kind' => $kind['title'], 'title' => $title, 'user' => $owner, 'url' => $url, 'date' => $row->{$kind['date']} ?? $row->created_at];
        }))->sortBy('date')->values();
    }

    /**
     * The ids of everything that's waiting, by kind.
     *
     * @param \App\Models\User\User $user
     *
     * @return array
     */
    public static function waitingIds($user) {
        return self::kinds($user)->map(fn ($kind) => $kind['query']->pluck($kind['query']->getModel()->getQualifiedKeyName())->map(fn ($id) => (int) $id)->all())->all();
    }
}
