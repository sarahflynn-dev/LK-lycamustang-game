<?php

namespace App\Services;

use App\Models\Download\Download;
use App\Models\Download\DownloadFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Download Service
    |--------------------------------------------------------------------------
    |
    | Handles the bases on the Downloads page, with their previews and files.
    |
    */

    /**
     * Creates or edits a base.
     *
     * @param Download|null         $download
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Download
     */
    public function saveDownload($download, $data, $user) {
        $isNew = !$download;
        // Files added now are removed if saving fails, and ones that were replaced are only removed once it has worked
        $added = $removed = ['previews' => [], 'files' => []];

        DB::beginTransaction();

        try {
            $fields = [
                'name'        => $data['name'],
                'section'     => $data['section'] ?? null,
                'description' => $data['description'] ?? null,
                'artist'      => $data['artist'] ?? null,
                'is_visible'  => !empty($data['is_visible']),
            ];
            if ($isNew) {
                $download = Download::create($fields);
            } else {
                $download->fill($fields);
            }

            if (isset($data['preview'])) {
                if ($download->preview) {
                    $removed['previews'][] = $download->preview;
                }
                // A new name each time, so browsers don't keep showing the old picture
                $name = $download->id.'-'.Str::random(12).'.'.$data['preview']->extension();
                $added['previews'][] = $name;
                $data['preview']->move(public_path(Download::PREVIEW_PATH), $name);
                $download->preview = $name;
            }

            foreach ($download->files()->get() as $file) {
                if (in_array($file->id, $data['remove_files'] ?? [])) {
                    $removed['files'][] = $file->storedPath;
                    $file->delete();
                } elseif (array_key_exists($file->id, $data['labels'] ?? [])) {
                    $file->update(['label' => $data['labels'][$file->id]]);
                }
            }

            foreach ($data['files'] ?? [] as $i => $upload) {
                $extension = strtolower($upload->getClientOriginalExtension());
                if (!in_array($extension, config('lorekeeper.downloads.extensions'), true)) {
                    throw new \Exception('"'.$upload->getClientOriginalName().'" isn\'t a type of file that can be uploaded.');
                }
                $size = $upload->getSize();
                $name = Str::random(40).'.'.$extension;
                $added['files'][] = DownloadFile::PATH.'/'.$name;
                if (!Storage::disk('local')->putFileAs(DownloadFile::PATH, $upload, $name)) {
                    throw new \Exception('Failed to save "'.$upload->getClientOriginalName().'".');
                }
                $download->files()->create([
                    'label'       => $data['new_labels'][$i] ?? null,
                    'name'        => Str::limit(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME), 180, '').'.'.$extension,
                    'stored_name' => $name,
                    'extension'   => $extension,
                    'size'        => $size,
                ]);
            }

            if ($download->is_visible && (!$download->preview || !$download->files()->exists())) {
                throw new \Exception('A base needs a preview and at least one file before it can be published.');
            }
            $download->save();

            if (!$this->logAdminAction($user, $isNew ? 'Created Download' : 'Edited Download', ($isNew ? 'Created ' : 'Edited ').e($download->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            $this->commitReturn($download);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
            $this->rollbackReturn(false);
            $this->removeFiles($added);

            return false;
        }

        $this->removeFiles($removed);

        return $download;
    }

    /**
     * Deletes a base, with its preview and files.
     *
     * @param Download              $download
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteDownload($download, $user) {
        DB::beginTransaction();

        try {
            $removed = [
                'previews' => array_filter([$download->preview]),
                'files'    => $download->files()->get()->map(fn ($file) => $file->storedPath)->all(),
            ];
            $download->files()->delete();
            $download->delete();

            if (!$this->logAdminAction($user, 'Deleted Download', 'Deleted '.e($download->name))) {
                throw new \Exception('Failed to log admin action.');
            }

            $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());

            return $this->rollbackReturn(false);
        }

        $this->removeFiles($removed);

        return true;
    }

    /**
     * Sorts the bases.
     *
     * @param string $data the ids, in order
     *
     * @return bool
     */
    public function sortDownloads($data) {
        DB::beginTransaction();

        try {
            foreach (array_reverse(explode(',', (string) $data)) as $sort => $id) {
                Download::where('id', (int) $id)->update(['sort' => $sort]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Removes previews and files from storage.
     *
     * @param array $files
     */
    private function removeFiles($files) {
        foreach ($files['previews'] as $name) {
            File::delete(public_path(Download::PREVIEW_PATH.'/'.$name));
        }
        Storage::disk('local')->delete($files['files']);
    }
}
