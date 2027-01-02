<?php

namespace App\Http\Controllers;

use App\Helpers\Genetics;
use App\Helpers\ListSort;
use App\Helpers\PageToggle;
use App\Models\Currency\Currency;
use App\Models\Feature\Feature;
use App\Models\Feature\FeatureCategory;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Mustang\MustangCategory;
use App\Models\Rarity;
use App\Models\Shop\Shop;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WorldController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | World Controller
    |--------------------------------------------------------------------------
    |
    | Displays information about the world, as entered in the admin panel.
    | Pages displayed by this controller form the site's encyclopedia.
    |
    */

    /**
     * Shows the index page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('world.index');
    }

    /**
     * Shows the genetics page, and reads a genotype if one is given.
     *
     * @return \Illuminate\Contracts\Support\Renderable|\Illuminate\Http\JsonResponse
     */
    public function getGenetics(Request $request) {
        $request->validate(['genotype' => 'nullable|string|max:500']);
        $genotype = $request->get('genotype');
        $result = $genotype ? Genetics::read($genotype) : null;

        if ($request->expectsJson()) {
            return response()->json($result ?? Genetics::read(null));
        }

        // Each trait's own page and rarity, by name. Traits that are hidden or don't exist are left out.
        $traits = Feature::visible(Auth::check() ? Auth::user() : null)->with('rarity')->get()->mapWithKeys(fn ($trait) => [$trait->name => [
            'url'    => url('world/traits').'?'.http_build_query(['name' => $trait->name, 'exact' => 1]),
            'rarity' => $trait->rarity,
        ]]);
        // Most common first. Traits of the same rarity keep the order they're listed in, and ones without a rarity go last
        $byRarity = fn ($list) => collect($list)->sortBy(fn ($row, $name) => $traits[Genetics::traitName($name)]['rarity']->sort ?? PHP_INT_MAX);

        return view('world.genetics', [
            'genotype'     => $genotype,
            'result'       => $result,
            'traits'       => $traits,
            'chart'        => $byRarity(Genetics::chart()),
            'guide'        => array_map($byRarity, config('lorekeeper.genetics.guide')),
            'anomalies'    => $byRarity(config('lorekeeper.genetics.anomalies')),
            'freeMarkings' => $byRarity(config('lorekeeper.genetics.free_markings')),
        ]);
    }

    /**
     * Makes a random genotype, for the dice beside staff genotype fields.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRandomGenotype() {
        $result = Genetics::random();
        if (!$result) {
            return response()->json(['error' => 'Couldn\'t make a genotype. Please try again.'], 500);
        }

        return response()->json($result);
    }

    /**
     * Shows the currency page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCurrencies(Request $request) {
        $query = Currency::query();
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%')->orWhere('abbreviation', 'LIKE', '%'.$name.'%');
        }

        return view('world.currencies', [
            'currencies' => PageToggle::paginate(ListSort::apply($query, 'alpha'), 20),
        ]);
    }

    /**
     * Shows the rarity page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getRarities(Request $request) {
        $query = Rarity::query();
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('world.rarities', [
            'rarities' => PageToggle::paginate(ListSort::apply($query, 'default'), 20),
        ]);
    }

    /**
     * Shows the species page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSpecieses(Request $request) {
        $query = Species::query();

        if (config('lorekeeper.extensions.species_trait_index.enable')) {
            $query->withCount('features');
        }

        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('world.specieses', [
            'specieses' => PageToggle::paginate(ListSort::apply($query->with(['subtypes' => function ($query) {
                $query->visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC');
            }])->visible(Auth::check() ? Auth::user() : null), 'default'), 20),
        ]);
    }

    /**
     * Shows the subtypes page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSubtypes(Request $request) {
        $query = Subtype::query()->with('species');
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('world.subtypes', [
            'subtypes' => PageToggle::paginate(ListSort::apply($query->visible(Auth::check() ? Auth::user() : null), 'default'), 20),
        ]);
    }

    /**
     * Shows the item categories page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getItemCategories(Request $request) {
        $query = ItemCategory::query();
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('world.item_categories', [
            'categories' => PageToggle::paginate(ListSort::apply($query->visible(Auth::check() ? Auth::user() : null), 'default'), 20),
        ]);
    }

    /**
     * Shows the trait categories page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getFeatureCategories(Request $request) {
        $query = FeatureCategory::query();
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('world.feature_categories', [
            'categories' => PageToggle::paginate(ListSort::apply($query->visible(Auth::check() ? Auth::user() : null), 'default'), 20),
        ]);
    }

    /**
     * Shows the traits page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getFeatures(Request $request) {
        $query = Feature::visible(Auth::check() ? Auth::user() : null)->with('category', 'rarity', 'species', 'subtype');

        $data = $request->only(['rarity_id', 'feature_category_id', 'species_id', 'subtype_id', 'name', 'sort']);

        if (isset($data['rarity_id']) && $data['rarity_id'] != 'none') {
            $query->where('rarity_id', $data['rarity_id']);
        }
        if (isset($data['feature_category_id']) && $data['feature_category_id'] != 'none') {
            if ($data['feature_category_id'] == 'withoutOption') {
                $query->whereNull('feature_category_id');
            } else {
                $query->where('feature_category_id', $data['feature_category_id']);
            }
        }
        if (isset($data['species_id']) && $data['species_id'] != 'none') {
            if ($data['species_id'] == 'withoutOption') {
                $query->whereNull('species_id');
            } else {
                $query->where('species_id', $data['species_id']);
            }
        }
        if (isset($data['subtype_id']) && $data['subtype_id'] != 'none') {
            if ($data['subtype_id'] == 'withoutOption') {
                $query->whereNull('subtype_id');
            } else {
                $query->where('subtype_id', $data['subtype_id']);
            }
        }
        if (isset($data['name'])) {
            // The Genetics page links to one trait, so "Cream" doesn't also list "Cream Pearl"
            if ($request->get('exact')) {
                $query->where('name', $data['name']);
            } else {
                $query->where('name', 'LIKE', '%'.$data['name'].'%');
            }
        }

        if (isset($data['sort'])) {
            switch ($data['sort']) {
                case 'alpha':
                    $query->sortAlphabetical();
                    break;
                case 'alpha-reverse':
                    $query->sortAlphabetical(true);
                    break;
                case 'category':
                    $this->sortFeatures($query);
                    break;
                case 'rarity':
                    $query->sortRarity()->sortAlphabetical();
                    break;
                case 'rarity-reverse':
                    $query->sortRarity(true)->sortAlphabetical();
                    break;
                case 'species':
                    $query->sortSpecies();
                    break;
                case 'subtypes':
                    $query->sortSubtype();
                    break;
                case 'newest':
                    $query->sortNewest();
                    break;
                case 'oldest':
                    $query->sortOldest();
                    break;
            }
        } else {
            $query->sortRarity(true)->sortAlphabetical();
        }

        return view('world.features', [
            'features'   => PageToggle::paginate($query->orderBy('id'), 20),
            'rarities'   => ['none' => 'Any Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'  => ['none' => 'Any Species'] + ['withoutOption' => 'Without Species'] + Species::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'   => ['none' => 'Any Build'] + ['withoutOption' => 'Without Build'] + Subtype::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'categories' => ['none' => 'Any Category'] + ['withoutOption' => 'Without Category'] + FeatureCategory::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows a species' visual trait list.
     *
     * @param mixed $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSpeciesFeatures($id) {
        $categories = FeatureCategory::orderBy('sort', 'DESC')->get();
        $rarities = Rarity::orderBy('sort', 'ASC')->get();

        $species = Species::visible(Auth::check() ? Auth::user() : null)->where('id', $id)->first();
        if (!$species) {
            abort(404);
        }
        if (!config('lorekeeper.extensions.species_trait_index.enable')) {
            abort(404);
        }

        $features = count($categories) ?
            $species->features()
                ->visible(Auth::check() ? Auth::user() : null)
                ->with('rarity', 'subtype')
                ->orderByRaw('FIELD(feature_category_id,'.implode(',', $categories->pluck('id')->toArray()).')')
                ->orderByRaw('FIELD(rarity_id,'.implode(',', $rarities->pluck('id')->toArray()).')')
                ->orderBy('has_image', 'DESC')
                ->orderBy('name')
                ->get()
                ->filter(function ($feature) {
                    if ($feature->subtype) {
                        return $feature->subtype->is_visible;
                    }

                    return true;
                })
                ->groupBy(['feature_category_id', 'id']) :
            $species->features()
                ->visible(Auth::check() ? Auth::user() : null)
                ->with('rarity', 'subtype')
                ->orderByRaw('FIELD(rarity_id,'.implode(',', $rarities->pluck('id')->toArray()).')')
                ->orderBy('has_image', 'DESC')
                ->orderBy('name')
                ->get()
                ->filter(function ($feature) {
                    if ($feature->subtype) {
                        return $feature->subtype->is_visible;
                    }

                    return true;
                })
                ->groupBy(['feature_category_id', 'id']);

        return view('world.species_features', [
            'species'    => $species,
            'categories' => $categories->keyBy('id'),
            'rarities'   => $rarities->keyBy('id'),
            'features'   => $features,
        ]);
    }

    /**
     * Provides a single trait's description html for use in a modal.
     *
     * @param mixed $speciesId
     * @param mixed $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSpeciesFeatureDetail($speciesId, $id) {
        $feature = Feature::where('id', $id)->with('species', 'subtype', 'rarity')->first();

        if (!$feature) {
            abort(404);
        }
        if (!config('lorekeeper.extensions.species_trait_index.trait_modals')) {
            abort(404);
        }

        return view('world._feature_entry', [
            'feature' => $feature,
        ]);
    }

    /**
     * Shows the items page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getItems(Request $request) {
        $query = Item::with('category')->released(Auth::user() ?? null);

        if (config('lorekeeper.extensions.item_entry_expansion.extra_fields')) {
            $query->with('artist', 'shopStock')->withCount('shopStock');
        }

        $categoryVisibleCheck = ItemCategory::visible(Auth::check() ? Auth::user() : null)->pluck('id', 'name')->toArray();
        // query where category is visible, or, no category and released
        $query->where(function ($query) use ($categoryVisibleCheck) {
            $query->whereIn('item_category_id', $categoryVisibleCheck)->orWhereNull('item_category_id');
        });
        $data = $request->only(['item_category_id', 'name', 'sort', 'artist']);
        if (isset($data['item_category_id']) && $data['item_category_id'] != 'none') {
            if ($data['item_category_id'] == 'withoutOption') {
                $query->whereNull('item_category_id');
            } else {
                $query->where('item_category_id', $data['item_category_id']);
            }
        }
        if (isset($data['name'])) {
            $query->where('name', 'LIKE', '%'.$data['name'].'%');
        }
        if (isset($data['artist']) && $data['artist'] != 'none') {
            $query->where('artist_id', $data['artist']);
        }

        if (isset($data['sort'])) {
            switch ($data['sort']) {
                case 'alpha':
                    $query->sortAlphabetical();
                    break;
                case 'alpha-reverse':
                    $query->sortAlphabetical(true);
                    break;
                case 'category':
                    $query->sortCategory();
                    break;
                case 'newest':
                    $query->sortNewest();
                    break;
                case 'oldest':
                    $query->sortOldest();
                    break;
            }
        } else {
            $query->sortCategory();
        }

        return view('world.items', [
            'items'      => PageToggle::paginate($query->orderBy('id'), 20),
            'categories' => ['none' => 'Any Category'] + ['withoutOption' => 'Without Category'] + ItemCategory::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'shops'      => Shop::orderBy('sort', 'DESC')->get(),
            'artists'    => ['none' => 'Any Artist'] + User::whereIn('id', Item::whereNotNull('artist_id')->pluck('artist_id')->toArray())->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the recipes page (Crafting System extension).
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getRecipes(Request $request) {
        $query = \App\Models\Recipe\Recipe::visible(Auth::user())->with('ingredients', 'limits');
        if ($request->get('name')) {
            $query->where('name', 'LIKE', '%'.$request->get('name').'%');
        }
        if ($request->get('type') == 'locked') {
            $query->where('needs_unlocking', 1);
        } elseif ($request->get('type') == 'free') {
            $query->where('needs_unlocking', 0);
        } elseif ($request->get('type') == 'known' && Auth::check()) {
            $query->knownBy(Auth::user());
        }

        return view('world.recipes.recipes', [
            'recipes' => PageToggle::paginate(ListSort::apply($query, 'alpha'), 20),
        ]);
    }

    /**
     * Shows a recipe's page (Crafting System extension).
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getRecipe($id) {
        $recipe = \App\Models\Recipe\Recipe::visible(Auth::user())->with('ingredients', 'limits')->find($id);
        if (!$recipe) {
            abort(404);
        }

        return view('world.recipes.recipe_page', [
            'recipe' => $recipe,
            'known'  => $recipe->isKnownBy(Auth::user()),
        ]);
    }

    /**
     * Shows an individual item's page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getItem($id) {
        $item = Item::where('id', $id)->released(Auth::user() ?? null)->with('category');

        if (config('lorekeeper.extensions.item_entry_expansion.extra_fields')) {
            $item->with('artist', 'shopStock')->withCount('shopStock');
        }

        $item = $item->first();

        if (!$item) {
            abort(404);
        }
        if ($item->category && !$item->category->is_visible) {
            if (Auth::check() ? !Auth::user()->isStaff : true) {
                abort(404);
            }
        }

        return view('world.item_page', [
            'item'        => $item,
            'imageUrl'    => $item->imageUrl,
            'name'        => $item->displayName,
            'description' => $item->parsed_description,
        ]);
    }

    /**
     * Shows the mustang categories page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangCategories(Request $request) {
        $query = MustangCategory::query()->with('sublist');

        $name = $request->get('name');
        if ($name) {
            $query->where(fn ($query) => $query->where('name', 'LIKE', '%'.$name.'%')->orWhere('code', 'LIKE', '%'.$name.'%'));
        }

        return view('world.mustang_categories', [
            'categories' => PageToggle::paginate(ListSort::apply($query->visible(Auth::check() ? Auth::user() : null), 'default'), 20),
        ]);
    }

    /**
     * Sorts traits by category, then from the most common rarity to the rarest.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     */
    private function sortFeatures($query) {
        // Categories can share a sort number, so their ID keeps each one's traits together
        $query->sortCategory()->orderBy('feature_category_id')->sortRarity(true);
    }
}
