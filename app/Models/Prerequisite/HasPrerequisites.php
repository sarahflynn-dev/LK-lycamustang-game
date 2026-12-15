<?php

namespace App\Models\Prerequisite;

/**
 * For things that can be locked until a user meets some requirements.
 */
trait HasPrerequisites {
    /**
     * Get what a user needs first. All of them have to be met.
     */
    public function prerequisites() {
        return $this->hasMany(Prerequisite::class, 'object_id')->where('object_type', $this->prerequisiteType)->orderBy('id');
    }

    /**
     * Gets the name this model goes by in the prerequisites table.
     */
    public function getPrerequisiteTypeAttribute() {
        return array_search(static::class, Prerequisite::TYPES);
    }

    /**
     * Checks whether a user meets every prerequisite.
     *
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function meetsPrerequisites($user) {
        return $this->prerequisites->every(fn ($prerequisite) => $prerequisite->isMetBy($user));
    }
}
