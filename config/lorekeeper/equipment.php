<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tack and Apparel
    |--------------------------------------------------------------------------
    |
    | Items become equipment when staff give them the Tack or Apparel tag.
    | Each item is made in a size, which decides who can wear it.
    |
    */

    // Item tag => the size its items are made in, unless staff choose otherwise
    'types' => [
        'tack'    => 'mustang',
        'apparel' => 'character',
    ],

    // Item tag => who the background goes behind. Each can have one, which doesn't use an apparel slot
    'backgrounds' => [
        'mustang_background' => 'mustang',
        'handler_background' => 'character',
    ],

    // Who can wear equipment, and the size they need
    'wearers' => [
        'mustang'   => ['name' => 'Mustangs', 'size' => 'Mustang size', 'model' => App\Models\Mustang\Mustang::class],
        'character' => ['name' => 'Characters', 'size' => 'Character size', 'model' => App\Models\Character\Character::class],
    ],
];
