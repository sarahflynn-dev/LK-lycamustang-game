<?php

namespace App\Models\Story;

trait HasStoryImage {
    /**
     * Gets the folder the image is stored in, within public.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/story/'.str_replace('story_', '', $this->getTable());
    }

    /**
     * Gets the file name of the image.
     *
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->id.'-'.$this->image_hash.'.'.$this->image_extension;
    }

    /**
     * Gets the path to the folder the image is stored in.
     *
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * Gets the URL of the image, or null if there isn't one.
     *
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image_hash ? asset($this->imageDirectory.'/'.$this->imageFileName) : null;
    }
}
