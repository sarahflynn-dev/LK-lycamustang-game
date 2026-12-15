<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Text pages
    |--------------------------------------------------------------------------
    |
    | A list of text pages that will be generated upon setup and cannot be
    | deleted from the admin panel. The array key is the page key.
    |
    */

    'terms'   => [
        'title' => 'Terms of Service',
        'text'  => 'This is the terms of usage of your site. Users will see a link to these terms when registering and a Terms link is displayed at the bottom of the layout.',
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'text'  => 'This is a page that explains how your site might use your members\' data. Users will see a link to this page when registering and a Privacy link is displayed at the bottom of the layout.',
    ],
    'about'   => [
        'title' => 'About',
        'text'  => '<p><strong>The Lyca Mustang HARPG is an art role-playing game based on a fictional equine breed.</strong></p><p>Any association to existing breeds, locations, or ARPGs are not intended.</p>',
    ],
    // World Expansion: the World info page (world/info).
    'world'   => [
        'title' => 'World',
        'text'  => '<p>This is the world information page. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'credits' => [
        'title' => 'Credits',
        'text'  => 'This page will contain credits for code, art, ect that has been used on your site!',
    ],
    // Linked from the Lyca Mustang footer.
    'getting-started' => [
        'title' => 'Getting Started',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'the-breed' => [
        'title' => 'The Breed',
        'text'  => file_get_contents(dirname(__DIR__, 2).'/resources/text/the-breed.html'),
    ],
    'character-rules' => [
        'title' => 'Character Rules',
        'text'  => file_get_contents(dirname(__DIR__, 2).'/resources/text/character-rules.html'),
    ],
    'catching-mustangs' => [
        'title' => 'Catching Mustangs',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'breeding' => [
        'title' => 'Breeding',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'selling' => [
        'title' => 'Selling',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'facilities' => [
        'title' => 'Facilities, Farms, and More',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'art-guidelines' => [
        'title' => 'Art Guidelines',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'xp-guide' => [
        'title' => 'XP Guide',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'faq' => [
        'title' => 'FAQ',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],

];
