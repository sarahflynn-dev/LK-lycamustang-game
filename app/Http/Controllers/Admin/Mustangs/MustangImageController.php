<?php

namespace App\Http\Controllers\Admin\Mustangs;

use App\Http\Controllers\Controller;
use App\Models\Feature\Feature;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangImage;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use App\Services\MustangManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MustangImageController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Mustang Image Controller
    |--------------------------------------------------------------------------
    |
    | Handles admin creation/editing of mustang images.
    |
    */

    /**
     * Shows the add image page. Existing mustangs only, not Genos.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getNewImage($slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        return view('mustang.admin.upload_image', [
            'mustang'    => $this->mustang,
            'rarities'   => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'  => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'   => ['0' => 'Select Subtype'] + Subtype::where('species_id', '=', $this->mustang->image->species_id)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'users'      => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'features'   => Feature::getDropdownItems(1),
            'isGeno'     => false,
        ]);
    }

    /**
     * Shows the edit image subtype portion of the modal.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getNewImageSubtype(Request $request) {
        $species = $request->input('species');
        $id = $request->input('id');

        return view('mustang.admin._upload_image_subtype', [
            'subtypes' => ['0' => 'Select Subtype'] + Subtype::where('species_id', '=', $species)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtype'  => $id,
        ]);
    }

    /**
     * Creates a new image for a mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postNewImage(Request $request, MustangManager $service, $slug) {
        $request->validate(MustangImage::$createRules, MustangImage::artSizeMessages());
        $data = $request->only(['image', 'artist_url', 'artist_id', 'designer_url', 'designer_id', 'species_id', 'subtype_id', 'rarity_id', 'feature_id', 'feature_data', 'is_valid', 'is_visible']);
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }
        if ($service->createImage($data, $this->mustang, Auth::user())) {
            flash('Image uploaded successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back()->withInput();
        }

        return redirect()->to($this->mustang->url.'/images');
    }

    /**
     * Shows the edit image features modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditImageFeatures($id) {
        $image = MustangImage::find($id);

        return view('mustang.admin._edit_features_modal', [
            'image'       => $image,
            'rarities'    => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'   => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'    => ['0' => 'Select Subtype'] + Subtype::where('species_id', '=', $image->species_id)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'features'    => Feature::getDropdownItems(1),
            'backgrounds' => self::backgroundOptions($image->mustang),
        ]);
    }

    /**
     * Edits the features of an image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditImageFeatures(Request $request, MustangManager $service, $id) {
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        // Height is edited here for mustangs; Genos have none
        if (!$image->mustang->is_geno) {
            $request->validate(Mustang::heightRules());
        }
        $data = $request->only(['species_id', 'subtype_id', 'rarity_id', 'feature_id', 'feature_data', 'background_item_id', 'height']);
        if ($service->updateImageFeatures($data, $image, Auth::user())) {
            flash('Mustang traits edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back()->withInput();
    }

    /**
     * Shows the edit image subtype portion of the modal.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditImageSubtype(Request $request) {
        $species = $request->input('species');
        $id = $request->input('id');

        return view('mustang.admin._edit_features_subtype', [
            'image'    => MustangImage::find($id),
            'subtypes' => ['0' => 'Select Subtype'] + Subtype::where('species_id', '=', $species)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the edit image notes modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditImageNotes($id) {
        return view('mustang.admin._edit_notes_modal', [
            'image' => MustangImage::find($id),
        ]);
    }

    /**
     * Edits the features of an image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditImageNotes(Request $request, MustangManager $service, $id) {
        $data = $request->only(['description']);
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        if ($service->updateImageNotes($data, $image, Auth::user())) {
            flash('Image notes edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the edit image credits modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditImageCredits($id) {
        return view('mustang.admin._edit_credits_modal', [
            'image' => MustangImage::find($id),
            'users' => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Edits the credits of an image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditImageCredits(Request $request, MustangManager $service, $id) {
        $data = $request->only(['artist_url', 'artist_id', 'designer_url', 'designer_id']);
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        if ($service->updateImageCredits($data, $image, Auth::user())) {
            flash('Image credits edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the reupload image modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getImageReupload($id) {
        return view('mustang.admin._reupload_image_modal', [
            'image' => MustangImage::find($id),
        ]);
    }

    /**
     * Reuploads an image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImageReupload(Request $request, MustangManager $service, $id) {
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        // Registration artwork and Geno images can be any size; every other Mustang image must be exactly the artwork size
        if ($image->mustang && $image->mustang->is_geno) {
            $request->validate(['image' => 'required|mimes:jpeg,jpg,gif,png,webp']);
        } else {
            $isRegistration = $image->mustang && $image->mustang->registration_image_id == $image->id;
            $request->validate(['image' => 'required|mimes:jpeg,jpg,gif,png,webp|max:20480'.($isRegistration ? '' : '|'.MustangImage::artSizeRule())], MustangImage::artSizeMessages());
        }
        $data = $request->only(['image']);
        if ($service->reuploadImage($data, $image, Auth::user())) {
            flash('Image uploaded successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Edits an image's settings.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImageSettings(Request $request, MustangManager $service, $id) {
        $data = $request->only(['is_valid', 'is_visible', 'show_background']);
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        if ($service->updateImageSettings($data, $image, Auth::user())) {
            flash('Image settings edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the set active image modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getImageActive($id) {
        return view('mustang.admin._active_image_modal', [
            'image' => MustangImage::find($id),
        ]);
    }

    /**
     * Sets an image to be the mustang's active image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImageActive(Request $request, MustangManager $service, $id) {
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        if ($service->updateActiveImage($image, Auth::user())) {
            flash('Active mustang image set successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the delete image modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getImageDelete($id) {
        return view('mustang.admin._delete_image_modal', [
            'image' => MustangImage::find($id),
        ]);
    }

    /**
     * Deletes an image.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImageDelete(Request $request, MustangManager $service, $id) {
        $image = MustangImage::find($id);
        if (!$image) {
            abort(404);
        }
        if ($service->deleteImage($image, Auth::user())) {
            flash('Mustang image deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Sorts a mustang's images.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortImages(Request $request, MustangManager $service, $slug) {
        $this->mustang = Mustang::where('slug', $slug)->first();
        if (!$this->mustang) {
            abort(404);
        }

        if ($service->sortImages($request->only(['sort']), $this->mustang, Auth::user())) {
            flash('Images sorted successfully.')->success();

            return redirect()->back();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * The backgrounds staff can put behind a mustang's art in Edit Traits: the one applied now, and the owner's spares.
     *
     * @param Mustang $mustang
     *
     * @return array
     */
    public static function backgroundOptions($mustang) {
        if (!$mustang->canWear) {
            return [];
        }
        $options = $mustang->user ? $mustang->getSpareBackgrounds()->all() : [];
        if ($item = $mustang->background()->with('stack.item')->first()?->stack?->item) {
            $options = [$item->id => $item->name.' (applied now)'] + $options;
        }

        return $options;
    }
}
