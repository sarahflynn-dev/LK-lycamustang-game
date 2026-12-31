<?php

namespace App\Http\Controllers;

use App\Helpers\Game;
use App\Services\GenoGenerator;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImportController extends Controller {
    /**
     * Shows what Certificates can be spent on.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(GenoGenerator $generator) {
        $limits = ImportService::limits();

        return view('imports.index', [
            'certificate' => ImportService::certificate(),
            'owned'       => ImportService::owned(Auth::user()),
            'randomCost'  => Game::setting('import_random_cost'),
            'customCost'  => Game::setting('import_custom_cost'),
            'limits'      => $limits,
            'choices'     => $generator->customChoices($limits),
        ]);
    }

    /**
     * Imports a random Geno.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRandom(ImportService $service) {
        return $this->result($service, $service->random(Auth::user()));
    }

    /**
     * Imports a Geno the user designed.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCustom(Request $request, ImportService $service) {
        return $this->result($service, $service->custom($this->design($request), Auth::user()));
    }

    /**
     * Works out what a design would look like, without making it.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPreview(Request $request, GenoGenerator $generator) {
        try {
            return response()->json(array_intersect_key($generator->custom($this->design($request), ImportService::limits()), array_flip(['genotype', 'phenotype'])));
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    /**
     * Reads the design form.
     *
     * @param Request $request
     *
     * @return array
     */
    private function design($request) {
        return $request->only(['sex', 'temperament', 'subtype_id', 'base', 'coat', 'markings', 'mutations', 'anomalies']);
    }

    /**
     * Shows how an import went.
     *
     * @param ImportService                    $service
     * @param \App\Models\Mustang\Mustang|bool $geno
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function result($service, $geno) {
        if ($geno) {
            flash('Your import has arrived: <a href="'.$geno->url.'">'.e($geno->phenotype ?: 'Geno').'</a>. It\'s in <a href="'.url('mustangs/genos').'">your Genos</a>.')->success();

            return redirect()->to('imports');
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash(e($error))->error();
        }

        return redirect()->to('imports')->withInput();
    }
}
