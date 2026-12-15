<?php

namespace App\Services;

use App\Facades\Settings;
use App\Models\Character\Character;
use App\Models\Character\CharacterCategory;
use App\Models\Mission\Mission;
use App\Models\Submission\SubmissionCharacter;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;

class CharacterService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Character Service
    |--------------------------------------------------------------------------
    |
    | Handles human characters, shown publicly as Handlers, and their categories.
    |
    */

    /**
     * Creates a character.
     *
     * @param array $data
     * @param User  $user
     *
     * @return bool|Character
     */
    public function createCharacter($data, $user) {
        DB::beginTransaction();

        try {
            if (!Settings::get('is_characters_open')) {
                throw new \Exception('New characters are closed at the moment.');
            }
            // Locked so that the limit holds if the form is sent twice at once
            User::where('id', $user->id)->lockForUpdate()->first();
            $limit = Settings::get('character_limit');
            if ($limit && Character::where('user_id', $user->id)->count() >= $limit) {
                throw new \Exception('You can have up to '.$limit.' character'.($limit == 1 ? '' : 's').'.');
            }

            $character = Character::create($this->characterData($data, $user) + ['user_id' => $user->id, 'is_visible' => 1, 'is_public' => isset($data['is_public'])]);
            $this->saveCharacterImage($character, $data);

            return $this->commitReturn($character);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a character.
     *
     * @param Character $character
     * @param array     $data
     * @param User      $user
     *
     * @return bool|Character
     */
    public function updateCharacter($character, $data, $user) {
        DB::beginTransaction();

        try {
            if (!$character->canEdit($user)) {
                throw new \Exception('You can only edit your own characters.');
            }

            $update = $this->characterData($data, $user, $character);
            if ($user->hasPower('manage_mustangs')) {
                $update['is_visible'] = isset($data['is_visible']);
            }
            if ($character->user_id == $user->id) {
                $update['is_public'] = isset($data['is_public']);
            }
            $character->update($update);
            $this->saveCharacterImage($character, $data);

            if ($character->user_id != $user->id && !$this->logAdminAction($user, 'Edited Character', 'Edited '.$character->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($character);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a character. Anything it is wearing goes back to its owner's inventory.
     *
     * @param Character $character
     * @param User      $user
     *
     * @return bool
     */
    public function deleteCharacter($character, $user) {
        DB::beginTransaction();

        try {
            if (!$character->canEdit($user)) {
                throw new \Exception('You can only delete your own characters.');
            }
            if ($character->user_id != $user->id && !$this->logAdminAction($user, 'Deleted Character', 'Deleted '.e($character->name))) {
                throw new \Exception('Failed to log admin action.');
            }
            $this->removeImageOnCommit($character);
            $character->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Changes the order of a user's characters.
     *
     * @param string $order comma-separated character IDs
     * @param User   $user
     */
    public function sortCharacters($order, $user) {
        DB::transaction(function () use ($order, $user) {
            foreach (array_reverse(explode(',', (string) $order)) as $sort => $id) {
                Character::where('user_id', $user->id)->where('id', (int) $id)->update(['sort' => $sort]);
            }
        });
    }

    /**
     * Creates or updates a category.
     *
     * @param CharacterCategory $category
     * @param array             $data
     * @param User              $user
     *
     * @return bool|CharacterCategory
     */
    public function saveCategory($category, $data, $user) {
        DB::beginTransaction();

        try {
            $action = $category->exists ? 'Edited' : 'Created';
            $category->fill([
                'name'               => $data['name'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => parse($data['description'] ?? null),
                'is_visible'         => isset($data['is_visible']),
            ])->save();

            if (!$this->logAdminAction($user, $action.' Character Category', $action.' '.$category->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($category);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a category.
     *
     * @param CharacterCategory $category
     * @param User              $user
     *
     * @return bool
     */
    public function deleteCategory($category, $user) {
        DB::beginTransaction();

        try {
            if ($category->characters()->exists()) {
                throw new \Exception('This category still has characters in it. Please move them to another category first.');
            }
            if ($mission = Mission::where('character_category_id', $category->id)->first()) {
                throw new \Exception('The mission '.e($mission->name).' places characters in this category. Please change its rewards first.');
            }
            (new PrerequisiteService)->checkUnused('Role', $category->id);
            if (SubmissionCharacter::where('character_category_id', $category->id)->whereRelation('submission', 'status', 'Pending')->exists()) {
                throw new \Exception('A mission entry waiting for approval would place a character in this category. Please process it first.');
            }
            if (!$this->logAdminAction($user, 'Deleted Character Category', 'Deleted '.e($category->name))) {
                throw new \Exception('Failed to log admin action.');
            }
            $category->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Changes the order of the categories.
     *
     * @param string $order comma-separated category IDs
     */
    public function sortCategories($order) {
        DB::transaction(function () use ($order) {
            foreach (array_reverse(explode(',', (string) $order)) as $sort => $id) {
                CharacterCategory::where('id', (int) $id)->update(['sort' => $sort]);
            }
        });
    }

    /**
     * Prepares form data for saving.
     *
     * @param array          $data
     * @param User           $user
     * @param Character|null $character
     *
     * @return array
     */
    private function characterData($data, $user, $character = null) {
        // Players earn categories from missions. Only staff can set one directly, and only once the character exists.
        $categoryId = $character?->character_category_id;
        if ($character && $user->hasPower('manage_mustangs') && array_key_exists('character_category_id', $data)) {
            $categoryId = $data['character_category_id'];
        }
        $description = parse($data['description'] ?? null);
        if (trim(str_replace("\u{A0}", ' ', html_entity_decode(strip_tags((string) $description)))) === '') {
            throw new \Exception('Please write a short bio.');
        }
        if (!isset($data['image']) && !$character?->image_hash) {
            throw new \Exception('Please add a picture.');
        }
        // A character can stay in a category that has since been hidden
        if ($categoryId && $categoryId != $character?->character_category_id && !CharacterCategory::visible($user)->where('id', $categoryId)->exists()) {
            throw new \Exception('Please choose a category from the list.');
        }

        return [
            'name'                  => $data['name'],
            'character_category_id' => $categoryId,
            'age'                   => $data['age'] ?? null,
            'height'                => $data['height'] ?? null,
            'misc'                  => $data['misc'] ?? null,
            'artist'                => $data['artist'] ?? null,
            'description'           => $data['description'] ?? null,
            'parsed_description'    => $description,
        ];
    }

    /**
     * Saves a character's image. The file name changes each time, so that browsers don't show an old one.
     *
     * @param Character $character
     * @param array     $data
     */
    private function saveCharacterImage($character, $data) {
        $image = $data['image'] ?? null;
        if (!$image) {
            return;
        }

        $this->removeImageOnCommit($character);
        $character->update([
            'image_hash'      => randomString(10),
            'image_extension' => $image->extension(),
        ]);
        if (!$this->handleImage($image, $character->imagePath, $character->imageFileName)) {
            throw new \Exception('Failed to save the image.');
        }
    }

    /**
     * Deletes a character's current image file, once the changes are saved.
     *
     * @param Character $character
     */
    private function removeImageOnCommit($character) {
        $path = $character->image_hash ? $character->imagePath.'/'.$character->imageFileName : null;
        DB::afterCommit(function () use ($path) {
            if ($path && file_exists($path)) {
                unlink($path);
            }
        });
    }
}
