<?php

namespace App\Services;

use App\Models\Character\CharacterCategory;
use App\Models\Item\Item;
use App\Models\Mission\Mission;
use App\Models\Prerequisite\Prerequisite;
use App\Models\Story\StoryStoryline;

class PrerequisiteService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Prerequisite Service
    |--------------------------------------------------------------------------
    |
    | Handles what missions and storylines require. These methods throw when
    | something is wrong, so call them inside another service's transaction.
    |
    */

    /**
     * Replaces the prerequisites of a mission or storyline.
     *
     * @param Mission|StoryStoryline $object
     * @param array                  $rows
     */
    public function save($object, $rows) {
        $type = $object->prerequisiteType;
        $object->prerequisites()->delete();

        $seen = [];
        foreach ($rows ?? [] as $row) {
            $model = Prerequisite::TYPES[$row['type']]::find($row['id']);
            if (!$model) {
                throw new \Exception('One of the prerequisites no longer exists. Please choose it again.');
            }
            $key = $row['type'].'-'.$model->id;
            if (isset($seen[$key])) {
                throw new \Exception(e($model->name).' is listed as a prerequisite twice.');
            }
            $seen[$key] = true;
            if ($this->leadsTo($row['type'], $model->id, $type, $object->id)) {
                throw new \Exception($row['type'] == $type && $model->id == $object->id ? 'This can\'t require itself.'
                    : e($model->name).' already depends on this, so players could never start either one.');
            }

            Prerequisite::create([
                'object_type'      => $type,
                'object_id'        => $object->id,
                'requirement_type' => $row['type'],
                'requirement_id'   => $model->id,
                'quantity'         => $row['type'] == 'Item' ? ($row['quantity'] ?? 1) : 1,
            ]);
        }
        $object->unsetRelation('prerequisites');
    }

    /**
     * Stops something from being deleted while a mission or storyline requires it.
     *
     * @param string $type
     * @param int    $id
     */
    public function checkUnused($type, $id) {
        $used = Prerequisite::where('requirement_type', $type)->where('requirement_id', $id)->get()->first(fn ($prerequisite) => $prerequisite->object);
        if ($used) {
            throw new \Exception('The '.strtolower($used->object_type).' '.e($used->object->name).' requires this. Please change its prerequisites first.');
        }
    }

    /**
     * Gets everything that can be required, for the form.
     *
     * @param Mission|StoryStoryline $object
     *
     * @return array
     */
    public function getOptions($object) {
        $type = $object->prerequisiteType;
        $list = fn ($models, $note) => $models->map(fn ($model) => ['value' => $model->id, 'text' => $model->name.($note($model) ? ' ('.$note($model).')' : '')])->values();

        return [
            'Role'      => $list(CharacterCategory::orderBy('sort', 'DESC')->orderBy('name')->get(), fn ($role) => $role->is_visible ? null : 'hidden'),
            'Storyline' => $list(StoryStoryline::orderBy('sort')->orderBy('id')->get()->where('id', '!=', $type == 'Storyline' ? $object->id : null), fn ($storyline) => $storyline->is_published ? null : 'draft'),
            'Mission'   => $list(Mission::orderBy('name')->get()->where('id', '!=', $type == 'Mission' ? $object->id : null), fn ($mission) => $mission->is_active ? ($mission->staff_only ? 'staff only' : null) : 'not active'),
            'Item'      => $list(Item::orderBy('name')->get(), fn ($item) => $item->is_released ? null : 'not released'),
        ];
    }

    /**
     * Checks whether one thing is, or depends on, another.
     *
     * @param string $type
     * @param int    $id
     * @param string $targetType
     * @param int    $targetId
     * @param array  $visited
     *
     * @return bool
     */
    private function leadsTo($type, $id, $targetType, $targetId, &$visited = []) {
        if ($type == $targetType && $id == $targetId) {
            return true;
        }
        if (isset($visited[$type.$id])) {
            return false;
        }
        $visited[$type.$id] = true;

        foreach (Prerequisite::where('object_type', $type)->where('object_id', $id)->get() as $next) {
            if ($this->leadsTo($next->requirement_type, $next->requirement_id, $targetType, $targetId, $visited)) {
                return true;
            }
        }

        return false;
    }
}
