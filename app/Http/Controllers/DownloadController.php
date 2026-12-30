<?php

namespace App\Http\Controllers;

use App\Models\Download\Download;
use App\Models\Download\DownloadFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller {
    /**
     * Sends one of a base's files. The route needs a login, and drafts are only for staff who can edit them.
     *
     * @param int $id
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function getFile($id) {
        $file = DownloadFile::findOrFail($id);
        if (!Download::visible(Auth::user())->where('id', $file->download_id)->exists() || !Storage::disk('local')->exists($file->storedPath)) {
            abort(404);
        }
        $file->increment('download_count');

        return Storage::disk('local')->download($file->storedPath, $file->name, [
            'Content-Type'           => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
