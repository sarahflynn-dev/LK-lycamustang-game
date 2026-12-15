<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Image Files
    |--------------------------------------------------------------------------
    |
    | This is a list of files that will appear in the image uploader
    | section of the admin panel, to be used in the site layout.
    |
    */

    // Shown behind art with no background item applied. The file names are used by App\Models\Traits\WearsEquipment
    'default-background-mustang'   => [
        'name'        => 'Default Background (Mustangs)',
        'description' => 'Shown behind every mustang that has no background item applied. Landscape works best, such as 2400px x 1500px. Keep the ground along the bottom edge, as the top and sides are cropped to fit.',
        'filename'    => 'default-background-mustang.png',
    ],
    'default-background-character' => [
        'name'        => 'Default Background (Handlers)',
        'description' => 'Shown behind every Character that has no background item applied. Portrait works best, such as 1500px x 2000px. Keep the ground along the bottom edge, as the top and sides are cropped to fit.',
        'filename'    => 'default-background-character.png',
    ],
    'mustangs'      => [
        'name'        => 'Mustangs Icon',
        'description' => 'The mustangs graphic on the front page. PNG format, default size of 200px x 200px (no restriction).',
        'filename'    => 'mustangs.png',
    ],
    'account'         => [
        'name'        => 'Account Icon',
        'description' => 'The account graphic on the front page. PNG format, default size of 200px x 200px (no restriction).',
        'filename'    => 'account.png',
    ],
    'inventory'       => [
        'name'        => 'Inventory Icon',
        'description' => 'The inventory graphic on the front page. PNG format, default size of 200px x 200px (no restriction).',
        'filename'    => 'inventory.png',
    ],
    'currency'        => [
        'name'        => 'Currency Icon',
        'description' => 'The bank graphic on the front page. PNG format, default size of 200px x 200px (no restriction).',
        'filename'    => 'currency.png',
    ],
    'geno'             => [
        'name'        => 'Geno Default Image',
        'description' => 'The default image used for Genos when no image is uploaded. PNG format, no size restriction.',
        'filename'    => 'geno.png',
    ],
    'geno-th'          => [
        'name'        => 'Geno Default Image (Thumbnail)',
        'description' => 'The default masterlist thumbnail used for Genos when no image is uploaded. PNG format, size of masterlist thumbnails.',
        'filename'    => 'geno-th.png',
    ],
    'meta-image'      => [
        'name'        => 'Meta Tag Image',
        'description' => 'The image displayed in meta tag previews on social media, discord, and the like. PNG format, no size restriction.',
        'filename'    => 'meta-image.png',
    ],
    'watermark'       => [
        'name'        => 'Watermark Image',
        'description' => 'Watermark for applying to masterlist images.',
        'filename'    => 'watermark.png',
    ],
    'content_warning' => [
        'name'        => 'Content Warning Thumbnail',
        'description' => 'Thumbnail used for gallery submissions with a set content warning. PNG format, size of masterlist thumbnails.',
        'filename'    => 'content_warning.png',
    ],
];
