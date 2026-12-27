<?php

namespace App\Http\Controllers\Admin;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Currency\Currency;
use App\Models\Gallery\GallerySubmission;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangTransfer;
use App\Models\Report\Report;
use App\Models\Submission\Submission;
use App\Models\Trade;
use App\Models\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller {
    /**
     * Show the admin dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        $openTransfersQueue = Settings::get('open_transfers_queue');
        $galleryRequireApproval = Settings::get('gallery_submissions_require_approval');
        $galleryCurrencyAwards = Settings::get('gallery_submissions_reward_currency');

        return view('admin.index', [
            'submissionCount'         => Submission::where('status', 'Pending')->whereNotNull('mission_id')->count(),
            'claimCount'              => Submission::where('status', 'Pending')->whereNull('mission_id')->count(),
            'designCount'             => MustangDesignUpdate::mustangs()->where('status', 'Pending')->count(),
            'genoCount'               => MustangDesignUpdate::genos()->where('status', 'Pending')->count(),
            'reportCount'             => Report::where('status', 'Pending')->count(),
            'assignedReportCount'     => Report::assignedToMe(Auth::user())->count(),
            'openTransfersQueue'      => $openTransfersQueue,
            'transferCount'           => $openTransfersQueue ? MustangTransfer::active()->where('is_approved', 0)->count() : 0,
            'tradeCount'              => $openTransfersQueue ? Trade::where('status', 'Pending')->count() : 0,
            'galleryRequireApproval'  => $galleryRequireApproval,
            'galleryCurrencyAwards'   => $galleryCurrencyAwards,
            'gallerySubmissionCount'  => GallerySubmission::collaboratorApproved()->where('status', 'Pending')->count(),
            'galleryAwardCount'       => GallerySubmission::requiresAward()->where('is_valued', 0)->count(),
            'queues'                  => $this->queues(Auth::user(), $openTransfersQueue, $galleryRequireApproval, $galleryCurrencyAwards),
            'recentLogs'              => AdminLog::with('user')->orderBy('id', 'DESC')->take(5)->get(),
        ]);
    }

    /**
     * Show admin logs.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getLogs(Request $request) {
        // get all staff users so we can search by them
        // have to check rank relation
        $staff = User::whereHas('rank', function ($query) {
            // check rank id = 1 OR the rank has existing relation powers
            $query->where('id', 1)->orWhereHas('powers');
        })->get()->pluck('name', 'id');

        $query = AdminLog::query();

        $data = $request->only(['user_id', 'action']);
        if (isset($data['user_id']) && $data['user_id'] != '') {
            $query->where('user_id', $data['user_id']);
        }
        if (isset($data['action']) && $data['action'] != '') {
            $query->where('action', $data['action']);
        }

        $query->orderBy('created_at', 'DESC');

        return view('admin.logs', [
            'logs'    => $query->paginate(20)->appends($request->query()),
            'staff'   => $staff,
            'actions' => AdminLog::pluck('action', 'action')->unique(),
        ]);
    }

    /**
     * Shows the staff reward settings index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getStaffRewardSettings() {
        return view('admin.staff_reward_settings', [
            'currency' => Currency::find(config('lorekeeper.extensions.staff_rewards.currency_id')),
            'settings' => DB::table('staff_actions')->orderBy('key')->paginate(20),
        ]);
    }

    /**
     * Edits a staff reward setting.
     *
     * @param string $key
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditStaffRewardSetting(Request $request, $key) {
        if (DB::table('staff_actions')->where('key', $key)->update(['value' => $request->get('value')])) {
            flash('Setting updated successfully.')->success();
        } else {
            flash('Invalid setting selected.')->success();
        }

        return redirect()->back();
    }

    /**
     * The review queues this staff member can see, each with its count and when its oldest item came in.
     * Waiting queues come first, oldest first.
     *
     * @param User $user
     * @param bool $openTransfersQueue
     * @param bool $galleryRequireApproval
     * @param bool $galleryCurrencyAwards
     *
     * @return \Illuminate\Support\Collection
     */
    private function queues($user, $openTransfersQueue, $galleryRequireApproval, $galleryCurrencyAwards) {
        $queues = collect();
        $add = function ($title, $text, $url, $query, $dateColumn = 'created_at') use ($queues) {
            $queues->push([
                'title'  => $title,
                'text'   => $text,
                'url'    => $url,
                'count'  => (clone $query)->count(),
                'oldest' => (clone $query)->min($dateColumn),
            ]);
        };

        if ($user->hasPower('manage_mustangs')) {
            $add('Mustang registrations', 'Design updates and new mustangs', 'admin/design-approvals/pending', MustangDesignUpdate::mustangs()->where('status', 'Pending'), 'submitted_at');
            $add('Geno approvals', 'Genos submitted as designs', 'admin/geno-approvals/pending', MustangDesignUpdate::genos()->where('status', 'Pending'), 'submitted_at');
            if ($openTransfersQueue) {
                $add('Mustang transfers', 'Ownership changes to approve', 'admin/masterlist/transfers/incoming', MustangTransfer::active()->where('is_approved', 0));
                $add('Trades', 'Mustang and item trades', 'admin/masterlist/trades/incoming', Trade::where('status', 'Pending'));
            }
        }
        if ($user->hasPower('manage_submissions')) {
            $add('Mission entries', 'Entries for missions', 'admin/submissions/pending', Submission::where('status', 'Pending')->whereNotNull('mission_id'));
            $add('Claims', 'Rewards claimed by members', 'admin/claims/pending', Submission::where('status', 'Pending')->whereNull('mission_id'));
            if ($galleryRequireApproval) {
                $add('Gallery submissions', 'Art and writing from members', 'admin/gallery/submissions/pending', GallerySubmission::collaboratorApproved()->where('status', 'Pending'));
            }
            $add('Gallery XP', 'Accepted art with XP to give', 'admin/gallery/xp/pending', GallerySubmission::awaitingXp());
            if ($galleryCurrencyAwards) {
                $add('Gallery rewards', 'Accepted gallery submissions to reward', 'admin/gallery/currency/pending', GallerySubmission::requiresAward()->where('is_valued', 0));
            }
        }
        if ($user->hasPower('manage_reports')) {
            $add('Reports', 'Reports waiting for staff', 'admin/reports/pending', Report::where(function ($query) use ($user) {
                $query->where('status', 'Pending')->orWhere(fn ($query) => $query->where('status', 'Assigned')->where('staff_id', $user->id));
            }));
        }

        return $queues->sortBy(fn ($queue) => $queue['count'] ? ($queue['oldest'] ?? '9999') : 'z'.$queue['title'])->values();
    }
}
