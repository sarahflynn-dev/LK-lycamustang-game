<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Item tags
    |--------------------------------------------------------------------------
    |
    | This is a list of tags that can be attached to items.
    | Add tags here to make them selectable in the admin panel.
    | The key must be unique, but names do not have to be.
    | These are the defaults: staff can change them on Admin > Item Tags.
    | "icon" is optional, and is the icon's CSS classes.
    |
    */

    'recipe' => [
        'name'             => 'Recipe',
        'text_color'       => '#ffffff',
        'background_color' => '#6d4c8a',
    ],

    'box'  => [
        'name'             => 'Box',
        'text_color'       => '#ffffff',
        'background_color' => '#f6993f',
    ],

    'slot' => [
        'name'             => 'Geno',
        'text_color'       => '#ffffff',
        'background_color' => '#1fd1a7',
    ],

    'tack' => [
        'name'             => 'Tack',
        'text_color'       => '#ffffff',
        'background_color' => '#b2501f',
        'icon'             => 'item-icon-tack',
    ],

    'apparel' => [
        'name'             => 'Apparel',
        'text_color'       => '#ffffff',
        'background_color' => '#3e3632',
    ],

    'mustang_background' => [
        'name'             => 'Background (Mustang)',
        'text_color'       => '#ffffff',
        'background_color' => '#4f6b3a',
        'icon'             => 'fas fa-image',
    ],

    'handler_background' => [
        'name'             => 'Background (Handler)',
        'text_color'       => '#ffffff',
        'background_color' => '#3f6478',
        'icon'             => 'fas fa-image',
    ],

    // Attached to art on the gallery form, for extra XP. At most three per piece.
    'gallery_addon_mustang' => [
        'name'             => 'Gallery Addon (Mustang)',
        'text_color'       => '#ffffff',
        'background_color' => '#7a5230',
    ],

    'gallery_addon_handler' => [
        'name'             => 'Gallery Addon (Handler)',
        'text_color'       => '#ffffff',
        'background_color' => '#3a5a7a',
    ],

    // Breeding items, picked on My Facility's breeding form. At most two per breeding, with different tags.
    'passing_basecoat' => [
        'name'             => 'Passing: Basecoat',
        'text_color'       => '#ffffff',
        'background_color' => '#a0662b',
    ],

    'passing_modifier' => [
        'name'             => 'Passing: Modifier',
        'text_color'       => '#ffffff',
        'background_color' => '#6b5a2e',
    ],

    'passing_mutation' => [
        'name'             => 'Passing: Mutation',
        'text_color'       => '#ffffff',
        'background_color' => '#6a3f6e',
    ],

    'passing_abnormality' => [
        'name'             => 'Passing: Abnormality',
        'text_color'       => '#ffffff',
        'background_color' => '#8a3a3a',
    ],

    'twin' => [
        'name'             => 'Twin',
        'text_color'       => '#ffffff',
        'background_color' => '#2f6f6a',
    ],

    'triplet' => [
        'name'             => 'Triplet',
        'text_color'       => '#ffffff',
        'background_color' => '#245a7a',
    ],

    'wildcard' => [
        'name'             => 'Wildcard',
        'text_color'       => '#ffffff',
        'background_color' => '#5b4a8a',
    ],

    // Used up when breeding with Group Horses, on top of the two items above.
    'group-horse-single' => [
        'name'             => 'Group Horse (Single)',
        'text_color'       => '#ffffff',
        'background_color' => '#8a5a2b',
    ],

    'group-horse-pair' => [
        'name'             => 'Group Horse (Pair)',
        'text_color'       => '#ffffff',
        'background_color' => '#5e3d1c',
    ],

    // Used up when caring for a horse on the herd page. Each item is for feeding, watering, grooming or resting.
    'care' => [
        'name'             => 'Horse Care',
        'text_color'       => '#ffffff',
        'background_color' => '#4f6b3a',
    ],

    // Used up in the Geno Studio, to change a Geno without staff approval.
    'geno-studio' => [
        'name'             => 'Geno Studio',
        'text_color'       => '#ffffff',
        'background_color' => '#7a3f5c',
    ],

    // Used up with the dice button on a Geno that has no lineage, to draw it again like a random import.
    'reroll_import_geno' => [
        'name'             => 'Re-Roll Import Geno',
        'text_color'       => '#ffffff',
        'background_color' => '#b2501f',
    ],

    // Used up with the repeat button on a Geno with two parents, to draw a new foal of theirs.
    'reroll_lineaged_geno' => [
        'name'             => 'Re-Roll Lineaged Geno',
        'text_color'       => '#ffffff',
        'background_color' => '#8f3f17',
    ],

    // Used up when sending a patrol, for better stats, more rewards or a shorter trip.
    'patrol' => [
        'name'             => 'Patrol',
        'text_color'       => '#ffffff',
        'background_color' => '#2f6f73',
    ],
];
