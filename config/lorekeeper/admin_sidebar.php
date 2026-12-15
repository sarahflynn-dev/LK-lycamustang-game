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
    |
    */

    'Admin'      => [
        'power' => 'admin',
        'links' => [
            [
                'name' => 'User Ranks',
                'url'  => 'admin/users/ranks',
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
        'power' => 'manage_reports',
        'links' => [
            [
                'name' => 'Report Queue',
                'url'  => 'admin/reports/pending',
            ],
        ],
    ],
    'News' => [
        'power' => 'manage_news',
        'links' => [
            [
                'name' => 'News',
                'url'  => 'admin/news',
            ],
        ],
    ],
    'Sales' => [
        'power' => 'manage_sales',
        'links' => [
            [
                'name' => 'Sales',
                'url'  => 'admin/sales',
            ],
        ],
    ],
    'Pages'       => [
        'power' => 'edit_pages',
        'links' => [
            [
                'name' => 'Pages',
                'url'  => 'admin/pages',
            ],
            [
                'name' => 'To-dos',
                'url'  => 'admin/todos',
            ],
        ],
    ],
    'Users'      => [
        'power' => 'edit_user_info',
        'links' => [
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
        'power' => 'manage_submissions',
        'links' => [
            [
                'name' => 'Gallery Submissions',
                'url'  => 'admin/gallery/submissions',
            ],
            [
                'name' => 'Gallery Currency Awards',
                'url'  => 'admin/gallery/currency',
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
        'power' => 'edit_inventories',
        'links' => [
            [
                'name' => 'Currency Grants',
                'url'  => 'admin/grants/user-currency',
            ],
            [
                'name' => 'Item Grants',
                'url'  => 'admin/grants/items',
            ],
        ],
    ],
    'Masterlist' => [
        'power' => 'manage_mustangs',
        'links' => [
            [
                'name' => 'Create Mustang',
                'url'  => 'admin/masterlist/create-mustang',
            ],
            [
                'name' => 'Create Geno',
                'url'  => 'admin/masterlist/create-geno',
            ],
            [
                'name' => 'Mustang Transfers',
                'url'  => 'admin/masterlist/transfers/incoming',
            ],
            [
                'name' => 'Mustang Trades',
                'url'  => 'admin/masterlist/trades/incoming',
            ],
            [
                'name' => 'Registrations',
                'url'  => 'admin/design-approvals/pending',
            ],
            [
                'name' => 'Geno Approvals',
                'url'  => 'admin/geno-approvals/pending',
            ],
        ],
    ],
    'Data'       => [
        'power' => 'edit_data',
        'links' => [
            [
                'name' => 'Galleries',
                'url'  => 'admin/data/galleries',
            ],
            [
                'name' => 'Mustang Categories',
                'url'  => 'admin/data/mustang-categories',
            ],
            [
                'name' => 'Character Categories',
                'url'  => 'admin/data/character-categories',
            ],
            [
                'name' => 'Sub Masterlists',
                'url'  => 'admin/data/sublists',
            ],
            [
                'name' => 'Rarities',
                'url'  => 'admin/data/rarities',
            ],
            [
                'name' => 'Species',
                'url'  => 'admin/data/species',
            ],
            [
                'name' => 'Subtypes',
                'url'  => 'admin/data/subtypes',
            ],
            [
                'name' => 'Traits',
                'url'  => 'admin/data/traits',
            ],
            [
                'name' => 'Shops',
                'url'  => 'admin/data/shops',
            ],
            [
                'name' => 'Currencies',
                'url'  => 'admin/data/currencies',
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
            [
                'name' => 'Loot Tables',
                'url'  => 'admin/data/loot-tables',
            ],
            [
                'name' => 'Items',
                'url'  => 'admin/data/items',
            ],
        ],
    ],
    'Story Mode' => [
        'power' => 'manage_story',
        'links' => [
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
        'power' => 'manage_raffles',
        'links' => [
            [
                'name' => 'Raffles',
                'url'  => 'admin/raffles',
            ],
        ],
    ],
    'Settings'   => [
        'power' => 'edit_site_settings',
        'links' => [
            [
                'name' => 'Site Settings',
                'url'  => 'admin/settings',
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
