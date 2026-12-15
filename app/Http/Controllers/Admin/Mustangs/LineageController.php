<?php

namespace App\Http\Controllers\Admin\Mustangs;

use App\Http\Controllers\Controller;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangLineage;
use App\Services\LineageManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LineageController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Lineage Controller
    |--------------------------------------------------------------------------
    |
    | Handles editing the lineages of mustangs and Genos.
    |
    */

    /**
     * Gets the edit lineage modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditLineage($id) {
        $mustang = Mustang::findOrFail($id);

        return view('mustang.admin._edit_lineage_modal', [
            'mustang' => $mustang,
            'lineage' => $mustang->lineage,
            'options' => MustangLineage::ancestorOptions($mustang->lineage, $mustang->id),
        ]);
    }

    /**
     * Edits a lineage.
     *
     * @param App\Services\LineageManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditLineage(Request $request, LineageManager $service, $id) {
        $mustang = Mustang::findOrFail($id);
        $request->validate(self::rules());
        if ($service->updateLineage($request->only(['lineage', 'lineage_autofill', 'lineage_update_descendants']), $mustang, Auth::user())) {
            flash('Lineage updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Gets the validation rules for submitted lineages.
     *
     * @return array
     */
    public static function rules() {
        return [
            'lineage'        => 'nullable|array',
            'lineage.*'      => 'array',
            'lineage.*.id'   => 'nullable|integer',
            'lineage.*.name' => 'nullable|string|max:191',
        ];
    }
}
