<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download\Download;
use App\Services\DownloadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class DownloadController extends Controller {
    /**
     * Shows the bases on the Downloads page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.downloads.index', [
            'downloads' => Download::sorted()->with('files')->get(),
        ]);
    }

    /**
     * Shows the create base page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateDownload() {
        return $this->form(new Download);
    }

    /**
     * Shows the edit base page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditDownload($id) {
        return $this->form(Download::with('files')->findOrFail($id));
    }

    /**
     * Creates or edits a base.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditDownload(Request $request, DownloadService $service, $id = null) {
        $download = $id ? Download::findOrFail($id) : null;
        $extensions = config('lorekeeper.downloads.extensions');
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'section'        => 'nullable|string|max:100',
            'description'    => 'nullable|string|max:1000',
            'artist'         => 'nullable|string|max:100',
            'is_visible'     => 'nullable|boolean',
            'preview'        => 'nullable|file|mimes:png,jpg,jpeg,gif,webp',
            'files'          => 'nullable|array|max:'.config('lorekeeper.downloads.files_per_save'),
            'files.*'        => ['file', function ($attribute, $file, $fail) use ($extensions) {
                if (!in_array(strtolower($file->getClientOriginalExtension()), $extensions, true)) {
                    $fail('"'.$file->getClientOriginalName().'" isn\'t a type of file that can be uploaded. Use one of these: '.implode(', ', $extensions).'.');
                }
            }],
            'new_labels'     => 'nullable|array',
            'new_labels.*'   => 'nullable|string|max:50',
            'labels'         => 'nullable|array',
            'labels.*'       => 'nullable|string|max:50',
            'remove_files'   => 'nullable|array',
            'remove_files.*' => 'integer',
        ]);

        if ($saved = $service->saveDownload($download, $data, Auth::user())) {
            flash($id ? 'Base updated successfully.' : 'Base created successfully.')->success();

            return redirect()->to($saved->adminUrl);
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput($request->except(['preview', 'files']));
    }

    /**
     * Gets the base deletion modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteDownload($id) {
        return view('admin.downloads._delete', ['download' => Download::withCount('files')->findOrFail($id)]);
    }

    /**
     * Deletes a base.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteDownload(DownloadService $service, $id) {
        if ($service->deleteDownload(Download::findOrFail($id), Auth::user())) {
            flash('Base deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('admin/downloads');
    }

    /**
     * Sorts the bases.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortDownloads(Request $request, DownloadService $service) {
        if ($service->sortDownloads($request->get('sort'))) {
            flash('Order saved successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the create or edit form.
     *
     * @param Download $download
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    private function form($download) {
        return view('admin.downloads.create_edit', [
            'download'   => $download,
            'sections'   => Download::whereNotNull('section')->distinct()->orderBy('section')->pluck('section'),
            'extensions' => config('lorekeeper.downloads.extensions'),
            'maxFiles'   => config('lorekeeper.downloads.files_per_save'),
            // The most the server accepts at once, in bytes, with room for the rest of the form
            'maxSize'    => (int) UploadedFile::getMaxFilesize() - 100 * 1024,
        ]);
    }
}
