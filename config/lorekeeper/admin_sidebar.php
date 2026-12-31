<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin Sidebar Links
    |--------------------------------------------------------------------------
    |
    | Admin panel sidebar links.
    | Add links here to have them show up in the admin panel.
    | Users that do not have the listed power will not be able to
    | view the links in that section.
    | Links are listed by name. Give a link a 'sort' to place it as if it had
    | another name, and a 'power' if its page needs a different one.
    | Put ['divider' => true] in a section's links to draw a line there; the links
    | between two dividers are still listed by name.
    |
    | Sections are shown under their 'group' heading (Community, Publishing,
    | World, Site), in 'position' order, with a Font Awesome 'icon'.
    | A section without a group goes under "Other", at the end.
    |
    */

    'Admin'      => [
        'group'    => 'Site',
        'icon'     => 'fas fa-cog',
        'position' => 12,
        'power'    => 'admin',
        'links'    => [
            [
                'name' => 'User Ranks',
                'url'  => 'admin/users/ranks',
            ],
            [
                'name' => 'Rank Rewards',
                'url'  => 'admin/rank-rewards',
            ],
            [
                'name' => 'Admin Logs',
                'url'  => 'admin/logs',
            ],
            [
                'name' => 'Staff Reward Settings',
                'url'  => 'admin/staff-reward-settings',
            ],
        ],
    ],
    'Reports'    => [
        'group'    => 'Community',
        'icon'     => 'far fa-flag',
        'position' => 2,
        'power'    => 'manage_reports',
        'links'    => [
            [
                'name' => 'Report Queue',
                'url'  => 'admin/reports/pending',
            ],
        ],
    ],
    'News' => [
        'group'    => 'Publishing',
        'icon'     => 'far fa-newspaper',
        'position' => 5,
        'power'    => 'manage_news',
        'links'    => [
            [
                'name' => 'News',
                'url'  => 'admin/news',
            ],
        ],
    ],
    'Sales' => [
        'group'    => 'Publishing',
        'icon'     => 'fas fa-tag',
        'position' => 6,
        'power'    => 'manage_sales',
        'links'    => [
            [
                'name' => 'Sales',
                'url'  => 'admin/sales',
            ],
        ],
    ],
    'Pages'       => [
        'group'    => 'Publishing',
        'icon'     => 'far fa-file-alt',
        'position' => 7,
        'power'    => 'edit_pages',
        'links'    => [
            [
                'name' => 'Pages',
                'url'  => 'admin/pages',
            ],
            [
                'name' => 'Downloads',
                'url'  => 'admin/downloads',
            ],
            [
                'name' => 'To-dos',
                'url'  => 'admin/todos',
            ],
        ],
    ],
    'Users'      => [
        'group'    => 'Community',
        'icon'     => 'fas fa-user-friends',
        'position' => 3,
        'power'    => 'edit_user_info',
        'links'    => [
            [
                'name' => 'User Index',
                'url'  => 'admin/users',
            ],
            [
                'name' => 'Invitation Keys',
                'url'  => 'admin/invitations',
            ],
        ],
    ],
    'Queues'     => [
        'group'    => 'Community',
        'icon'     => 'fas fa-inbox',
        'position' => 1,
        'power'    => 'manage_submissions',
        'links'    => [
            [
                'name' => 'Everything Waiting',
                'url'  => 'admin/queue',
            ],
            ['divider' => true],
            [
                'name' => 'Facility Openings',
                'url'  => 'admin/art-requests?type=facility',
            ],
            [
                'name' => 'Story Art',
                'url'  => 'admin/art-requests?type=story',
            ],
            [
                'name' => 'Gallery Submissions',
                'url'  => 'admin/gallery/submissions',
            ],
            [
                'name' => 'Gallery Currency Awards',
                'url'  => 'admin/gallery/currency',
            ],
            [
                'name' => 'Gallery XP',
                'url'  => 'admin/gallery/xp',
            ],
            [
                'name' => 'Mission Entries',
                'url'  => 'admin/submissions',
            ],
            [
                'name' => 'Claim Submissions',
                'url'  => 'admin/claims',
            ],
        ],
    ],
    'Grants'     => [
        'group'    => 'Community',
        'icon'     => 'fas fa-gift',
        'position' => 4,
        'power'    => 'edit_inventories',
        'links'    => [
            [
                'name' => 'Currency Grants',
                'url'  => 'admin/grants/user-currency',
            ],
            [
                'name' => 'Item Grants',
                'url'  => 'admin/grants/items',
            ],
            [
                'name' => 'Recipe Grants',
                'url'  => 'admin/grants/recipes',
            ],
        ],
    ],
    'Masterlist' => [
        'group'    => 'World',
        'icon'     => 'fas fa-horse-head',
        'position' => 9,
        'power'    => 'manage_mustangs',
        'links'    => [
            [
                'name' => 'Create Geno',
                'url'  => 'admin/masterlist/create-geno',
            ],
            [
                'name' => 'Create Mustang',
                'url'  => 'admin/masterlist/create-mustang',
            ],
            ['divider' => true],
            [
                'name' => 'Geno Submissions',
                'url'  => 'admin/geno-approvals/pending',
            ],
            [
                'name' => 'Registration Requests',
                'url'  => 'admin/design-approvals/pending',
            ],
            ['divider' => true],
            [
                'name' => 'User Transfers',
                'url'  => 'admin/masterlist/transfers/incoming',
            ],
            [
                'name' => 'Mustang Trades',
                'url'  => 'admin/masterlist/trades/incoming',
            ],

        ],
    ],
    'Data'       => [
        'group'    => 'World',
        'icon'     => 'fas fa-database',
        'position' => 10,
        'power'    => 'edit_data',
        'links'    => [
            [
                'name' => 'Facilities',
                'url'  => 'admin/data/facilities',
            ],
            [
                'name' => 'Missions',
                'url'  => 'admin/data/missions',
            ],
            [
                'name'  => 'Sightings',
                'url'   => 'admin/sightings',
                'sort'  => 'Missions 2',
                'power' => 'manage_mustangs',
            ],
            ['divider' => true],
            [
                'name' => 'Galleries',
                'url'  => 'admin/data/galleries',
            ],
            ['divider' => true],
            [
                'name' => 'Mustang Categories',
                'url'  => 'admin/data/mustang-categories',
            ],
            [
                'name' => 'Handler Categories',
                'url'  => 'admin/data/character-categories',
            ],
            ['divider' => true],
            [
                'name' => 'Sublists',
                'url'  => 'admin/data/sublists',
            ],
            [
                'name' => 'Rarities',
                'url'  => 'admin/data/rarities',
            ],
            [
                'name' => 'Species (Breeds)',
                'url'  => 'admin/data/species',
            ],
            [
                'name' => 'Subtypes (Builds)',
                'url'  => 'admin/data/subtypes',
            ],
            [
                'name' => 'Traits & Genetics',
                'url'  => 'admin/data/traits',
            ],
            [
                'name' => 'Items & Apparel',
                'url'  => 'admin/data/items',
            ],
            [
                'name' => 'Item Tags',
                'url'  => 'admin/data/item-tags',
                'sort' => 'Items & Apparel 2',
            ],
            ['divider' => true],
            [
                'name' => 'Stores',
                'url'  => 'admin/data/shops',
            ],
            [
                'name' => 'Dailies',
                'url'  => 'admin/data/dailies',
            ],
            [
                'name' => 'Character Creators',
                'url'  => 'admin/data/creators',
            ],
            [
                'name' => 'Recipes',
                'url'  => 'admin/data/recipes',
            ],
            [
                'name' => 'XP & Levels',
                'url'  => 'admin/data/xp',
                // Right above Currency
                'sort' => 'Currenc',
            ],
            [
                'name' => 'Trail Patrols',
                'url'  => 'admin/data/patrols',
            ],
            [
                'name' => 'Facility Levels',
                'url'  => 'admin/data/facility-levels',
            ],
            [
                'name' => 'Currency',
                'url'  => 'admin/data/currencies',
            ],
            [
                'name' => 'Random Genos',
                'url'  => 'admin/data/random-genos',
            ],
            [
                'name' => 'Rewards & Tables',
                'url'  => 'admin/data/loot-tables',
            ],
        ],
    ],
    'World Lore' => [
        'group'    => 'World',
        'icon'     => 'fas fa-globe-americas',
        'position' => 10.5,
        'power'    => 'manage_world',
        'links'    => [
            [
                'name' => 'Glossary',
                'url'  => 'admin/world/glossary',
            ],
            [
                'name' => 'Locations',
                'url'  => 'admin/world/locations',
            ],
            [
                'name' => 'Location Types',
                'url'  => 'admin/world/location-types',
            ],
            [
                'name' => 'Fauna',
                'url'  => 'admin/world/faunas',
            ],
            [
                'name' => 'Fauna Categories',
                'url'  => 'admin/world/fauna-categories',
            ],
            [
                'name' => 'Flora',
                'url'  => 'admin/world/floras',
            ],
            [
                'name' => 'Flora Categories',
                'url'  => 'admin/world/flora-categories',
            ],
            [
                'name' => 'Events',
                'url'  => 'admin/world/events',
            ],
            [
                'name' => 'Event Categories',
                'url'  => 'admin/world/event-categories',
            ],
            [
                'name' => 'Figures',
                'url'  => 'admin/world/figures',
            ],
            [
                'name' => 'Figure Categories',
                'url'  => 'admin/world/figure-categories',
            ],
            [
                'name' => 'Factions',
                'url'  => 'admin/world/factions',
            ],
            [
                'name' => 'Faction Types',
                'url'  => 'admin/world/faction-types',
            ],
            [
                'name' => 'Concepts',
                'url'  => 'admin/world/concepts',
            ],
            [
                'name' => 'Concept Categories',
                'url'  => 'admin/world/concept-categories',
            ],
        ],
    ],
    'Story Mode' => [
        'group'    => 'World',
        'icon'     => 'fas fa-book-open',
        'position' => 11,
        'power'    => 'manage_story',
        'links'    => [
            [
                'name' => 'Storylines',
                'url'  => 'admin/story/storylines',
                'sort' => '1',
            ],
            [
                'name' => 'Sprite Sets',
                'url'  => 'admin/story/sprite-sets',
                'sort' => '2',
            ],
            [
                'name' => 'Backgrounds',
                'url'  => 'admin/story/backgrounds',
                'sort' => '3',
            ],
            [
                'name' => 'Music & Sounds',
                'url'  => 'admin/story/tracks',
                'sort' => '4',
            ],
            [
                'name' => 'Effects',
                'url'  => 'admin/story/effects',
                'sort' => '5',
            ],
            [
                'name' => 'Player Progress',
                'url'  => 'admin/story/progress',
                'sort' => '6',
            ],
        ],
    ],
    'Raffles'    => [
        'group'    => 'Publishing',
        'icon'     => 'fas fa-ticket-alt',
        'position' => 8,
        'power'    => 'manage_raffles',
        'links'    => [
            [
                'name' => 'Raffles',
                'url'  => 'admin/raffles',
            ],
        ],
    ],
    'Settings'   => [
        'group'    => 'Site',
        'icon'     => 'fas fa-sliders-h',
        'position' => 13,
        'power'    => 'edit_site_settings',
        'links'    => [
            [
                'name' => 'Site Settings',
                'url'  => 'admin/settings',
            ],
            [
                'name' => 'Game Setup',
                'url'  => 'admin/game-setup',
            ],
            [
                'name' => 'Game Settings',
                'url'  => 'admin/game-settings',
            ],
            [
                'name' => 'Site Images',
                'url'  => 'admin/images',
            ],
            [
                'name' => 'File Manager',
                'url'  => 'admin/files',
            ],
        ],
    ],
];
