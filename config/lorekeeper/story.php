<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Story Mode
    |--------------------------------------------------------------------------
    |
    | Choices used by the Story Mode editor. The animations and built-in effects
    | are drawn by public/js/story-player.js and public/css/story.css, so adding
    | a new one here needs code there too.
    |
    */

    'positions' => ['left' => 'Left', 'center' => 'Center', 'right' => 'Right'],

    'animations' => [
        'shake'    => 'Shake',
        'shiver'   => 'Shiver',
        'jump'     => 'Jump',
        'bounce'   => 'Bounce',
        'fall'     => 'Fall',
        'slam'     => 'Slam',
        'fade-in'  => 'Fade In',
        'fade-out' => 'Fade Out',
        'slide-in' => 'Slide In',
        'sway'     => 'Sway',
        'zoom'     => 'Zoom',
    ],

    // Built-in effects and the color each one starts with. These are added to the effects library when Story Mode is installed.
    'effects' => [
        'sparkle'   => ['name' => 'Sparkle', 'color' => '#fff3b0'],
        'gloom'     => ['name' => 'Gloom', 'color' => '#1b1430'],
        'rain'      => ['name' => 'Rain', 'color' => '#b9d4ea'],
        'sunshine'  => ['name' => 'Sunshine', 'color' => '#ffd56b'],
        'fuwa'      => ['name' => 'Fuwa Fuwa', 'color' => '#ffc4dd'],
        'snow'      => ['name' => 'Snow', 'color' => '#ffffff'],
        'petals'    => ['name' => 'Petals', 'color' => '#ff9fb8'],
        'fireflies' => ['name' => 'Fireflies', 'color' => '#d8ff7a'],
        'fog'       => ['name' => 'Fog', 'color' => '#e6ebee'],
        'lightning' => ['name' => 'Lightning', 'color' => '#eaf2ff'],
    ],

    // How an uploaded effect image moves
    'motions' => [
        'still'  => 'Still',
        'drift'  => 'Drift (sways gently)',
        'scroll' => 'Scroll (moves across and repeats)',
        'pulse'  => 'Pulse (fades in and out)',
    ],

    'operators' => ['>=' => 'is at least', '<=' => 'is at most', '=' => 'is exactly'],

    // Upload limits, in KB
    'image_limit' => 10240,
    'audio_limit' => 30720,

    'max_choices' => 6,
];
