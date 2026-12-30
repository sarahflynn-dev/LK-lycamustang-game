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
        'text'  => '<p><strong>Welcome to the Lyca Mustang HARPG! This website is an art role-playing game based on a fictional equine breed.</strong></p><p>Any association to existing breeds, locations, or ARPGs are not intended.</p>',
    ],
    // World Expansion: the World info page (world/info).
    'world'   => [
        'title' => 'World',
        'text'  => '<p>Welcome to the Lyca Conservation & Research Facility, also known as the LCRF. Search through our records here to learn about information unique to the organization.</p><h2>Our History</h2><p>[Placeholder] Write about how the facility began and the events that shaped it.</p><h2>The Land</h2><p>[Placeholder] Write about the places the mustangs live, such as the terrain, seasons and landmarks.</p><h2>The Mustangs</h2><p>[Placeholder] Write about where the wild herds came from and their place in this world.</p><h2>Life at the Facility</h2><p>[Placeholder] Write about the people who work here and what they do each day.</p>',
    ],
    'credits' => [
        'title' => 'Credits',
        'text'  => 'This page contains credits for code, art, and mroe that has been used on your site.',
    ],
    // Linked from the Lyca Mustang footer.
    'getting-started' => [
        'title' => 'Getting Started',
        'text'  => '<p>Learn about how to get started playing the Lyca Mustang HARPG browser game.</p>',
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
        'text'  => '<p>Learn about the semi-fantasy, mandalean breeding system unique to the Lyca breed and test out pairings on this page.</p>',
    ],
    'selling' => [
        'title' => 'Selling',
        'text'  => '<p>This page is under construction.</p>',
    ],
    'facilities' => [
        'title' => 'Facilities, Herds, and More',
        'text'  => '<p>This page has not been written yet. Staff can edit it from the admin panel, under Pages.</p>',
    ],
    'art-guidelines' => [
        'title' => 'Art Guidelines',
        'text'  => '<p>Guidelines for artwork & literature in context to XP values for submissions.</p>',
    ],
    'xp-guide' => [
        'title' => 'XP Guide',
        'text'  => '<p>All information on the XP system, ranking levels, and rewards.</p>',
    ],
    // The bases are added below this text, from Admin > Downloads.
    'downloads' => [
        'title' => 'Downloads',
        'text'  => '<p>Download official bases for all Lyca builds and foal lineart.</p>',
    ],
    'faq' => [
        'title' => 'FAQ',
        'text'  => '<p>Questions, credits, and sources.</p>',
    ],

];
