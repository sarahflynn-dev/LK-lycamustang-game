<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArtRequest;
use App\Services\ApprovalQueue;
use App\Services\ArtRequestService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller {
    /**
     * Shows everything that's waiting for this staff member, whatever kind it is.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getQueue(Request $request) {
        $summary = ApprovalQueue::summary(Auth::user());
        $kind = $summary->has($request->get('kind')) ? $request->get('kind') : null;
        $items = ApprovalQueue::items(Auth::user(), $kind);
        $page = max(1, (int) $request->get('page'));

        return view('admin.approvals.queue', [
            'kinds' => $summary,
            'kind'  => $kind,
            'items' => new LengthAwarePaginator($items->forPage($page, 30), $items->count(), 30, $page, ['path' => url('admin/queue'), 'query' => array_filter(['kind' => $kind])]),
        ]);
    }

    /**
     * Shows Facility openings or story art.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getArtRequests(Request $request) {
        $type = $request->get('type') == 'story' ? 'story' : 'facility';
        $status = in_array($request->get('status'), ['Approved', 'Rejected']) ? $request->get('status') : 'Pending';

        return view('admin.approvals.art_requests', [
            'type'     => $type,
            'status'   => $status,
            'requests' => ArtRequest::where('type', $type)->where('status', $status)->with('user', 'staff', 'submission')
                ->orderBy('id', $status == 'Pending' ? 'ASC' : 'DESC')->paginate(20)->appends(['type' => $type, 'status' => $status]),
        ]);
    }

    /**
     * Shows one request, to approve or reject.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getArtRequest($id) {
        return view('admin.approvals.art_request', ['artRequest' => ArtRequest::with('user', 'staff', 'submission')->findOrFail($id)]);
    }

    /**
     * Approves or rejects a request.
     *
     * @param int    $id
     * @param string $action
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postArtRequest(Request $request, ArtRequestService $service, $id, $action) {
        $data = $request->validate(['staff_comments' => 'nullable|string|max:1000']);

        if ($service->$action($id, $data['staff_comments'] ?? null, Auth::user())) {
            flash($action == 'approve' ? 'Approved. The player has been told.' : 'Rejected. The player has been told, and can send another piece.')->success();

            return redirect()->to('admin/queue');
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
