<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\Mustang\GenoPreset;
use App\Models\Rarity;
use App\Services\GenoGenerator;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class GenoPresetController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Random Geno Controller
    |--------------------------------------------------------------------------
    |
    | Handles the saved limits for random Genos given as rewards.
    |
    */

    /**
     * Shows the presets.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.genos.presets', ['presets' => GenoPreset::with('rarity')->orderBy('name')->paginate(20)]);
    }

    /**
     * Shows the form for a preset, with a few examples of what a saved one draws.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEdit(GenoGenerator $generator, $id = null) {
        $preset = $id ? GenoPreset::findOrFail($id) : new GenoPreset(['max_markings' => 2, 'max_mutations' => 1, 'max_anomalies' => 0]);

        return view('admin.genos.preset', [
            'preset'   => $preset,
            'rarities' => Rarity::orderBy('sort')->pluck('name', 'id'),
            'examples' => $id ? collect(range(1, 5))->map(fn () => $generator->draw($preset->limits)) : collect(),
            'uses'     => $id ? $preset->uses : [],
        ]);
    }

    /**
     * Saves a preset.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEdit(Request $request, UserService $service, $id = null) {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('geno_presets')->ignore($id)],
            'rarity_id'     => 'nullable|exists:rarities,id',
            'max_markings'  => 'required|integer|between:0,12',
            'max_mutations' => 'required|integer|between:0,10',
            'max_anomalies' => 'required|integer|between:0,5',
            'temperament'   => 'nullable|in:Wild,Domestic',
        ]);
        $preset = $id ? GenoPreset::findOrFail($id) : new GenoPreset;
        $preset->fill($data)->save();
        $service->logAdminAction(Auth::user(), ($id ? 'Edited' : 'Created').' Random Geno', ($id ? 'Edited ' : 'Created ').e($preset->name));
        flash('Random Geno saved.')->success();

        return redirect()->to('admin/data/random-genos/edit/'.$preset->id);
    }

    /**
     * Deletes a preset, unless a reward still uses it.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(UserService $service, $id) {
        $preset = GenoPreset::findOrFail($id);
        if ($uses = $preset->uses) {
            flash('This is still a reward for '.implode(' and ', $uses).'. Remove it there first.')->error();

            return redirect()->back();
        }
        $preset->delete();
        $service->logAdminAction(Auth::user(), 'Deleted Random Geno', 'Deleted '.e($preset->name));
        flash('Random Geno deleted.')->success();

        return redirect()->to('admin/data/random-genos');
    }
}
