<?php

namespace App\Http\Controllers\Mustangs;

use App\Http\Controllers\Controller;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangLineage;
use App\Models\Mustang\MustangLineageRestriction;
use Illuminate\Support\Facades\Auth;

class LineageController extends Controller {
    /**
     * Shows a mustang's lineage, with a few of its descendants.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getLineage($slug) {
        $mustang = $this->findMustang($slug, MustangLineageRestriction::NO_LINEAGE);
        $descendants = [];
        if ($mustang->lineageRestriction < MustangLineageRestriction::NO_DESCENDANTS) {
            foreach (array_keys(self::DESCENDANTS) as $i => $type) {
                $query = MustangLineage::descendants($mustang, $i + 1, Auth::user());
                $descendants[$type] = [
                    'title'    => self::DESCENDANTS[$type],
                    'total'    => $query->count(),
                    'mustangs' => $query->with('image')->limit(4)->get(),
                ];
            }
        }

        return view('mustang.lineage', [
            'mustang'     => $mustang,
            'descendants' => $descendants,
        ]);
    }

    /**
     * Shows all of a mustang's children, grandchildren or great-grandchildren.
     *
     * @param string $slug
     * @param string $type
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDescendants($slug, $type) {
        $mustang = $this->findMustang($slug, MustangLineageRestriction::NO_DESCENDANTS);
        $generation = array_search($type, array_keys(self::DESCENDANTS)) + 1;

        return view('mustang.descendants', [
            'mustang'  => $mustang,
            'title'    => self::DESCENDANTS[$type],
            'type'     => $type,
            'mustangs' => MustangLineage::descendants($mustang, $generation, Auth::user())->with('image')->paginate(24),
        ]);
    }

    /**
     * Finds a mustang the user can see, if it isn't restricted.
     *
     * @param string $slug
     * @param int    $level
     *
     * @return Mustang
     */
    private function findMustang($slug, $level) {
        $mustang = Mustang::geno(0)->visible(Auth::user())->where('slug', $slug)->firstOrFail();
        if ($mustang->lineageRestriction >= $level) {
            abort(404);
        }

        return $mustang;
    }
    /*
    |--------------------------------------------------------------------------
    | Lineage Controller
    |--------------------------------------------------------------------------
    |
    | Handles displaying a mustang's lineage and descendants.
    |
    */

    private const DESCENDANTS = [
        'children'            => 'Children',
        'grandchildren'       => 'Grandchildren',
        'great-grandchildren' => 'Great-Grandchildren',
    ];
}
