<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Game Settings
    |--------------------------------------------------------------------------
    |
    | The numbers that pace the game, and what each one starts as.
    | Staff change them on Admin > Game Settings, which saves them as site settings.
    | Read them with App\Helpers\Game::setting('key').
    |
    */

    'settings' => [
        'Sightings' => [
            'sightings_per_week'   => ['name' => 'Mustangs released each week', 'default' => 5, 'min' => 0, 'max' => 100],
            'sighting_pass_chance' => ['name' => 'Chance that a chase choice works (%)', 'default' => 60, 'min' => 1, 'max' => 100],
            'sighting_cooldown'    => ['name' => 'Wait after a failed chase (minutes)', 'default' => 2, 'min' => 0, 'max' => 1440],
            'sighting_claim_days'  => ['name' => 'Days to draw a caught mustang', 'default' => 7, 'min' => 1, 'max' => 90, 'help' => 'After this, the mustang goes back to Sightings. The clock stops while staff review the art.'],
            'sighting_retry_days'  => ['name' => 'Fewest days left after rejected art', 'default' => 2, 'min' => 1, 'max' => 90],
        ],
        'Energy & Care' => [
            'energy_max'       => ['name' => 'Most energy a horse has', 'default' => 100, 'min' => 10, 'max' => 1000],
            'energy_hours'     => ['name' => 'Hours to go from empty to full energy', 'default' => 10, 'min' => 1, 'max' => 168],
            'care_streak_days' => ['name' => 'Days of full care in a row for the training bonus', 'default' => 3, 'min' => 1, 'max' => 60],
            'care_bonus'       => ['name' => 'Training bonus for good care (%)', 'default' => 20, 'min' => 0, 'max' => 200, 'help' => 'Multiplies the chance of a stat going up. At 20, a 50% chance becomes 60%.'],
        ],
        'Training' => [
            'train_energy'      => ['name' => 'Energy used each time', 'default' => 5, 'min' => 1, 'max' => 1000],
            'train_daily_limit' => ['name' => 'Times each stat can go up in a day', 'default' => 3, 'min' => 1, 'max' => 100],
            'train_xp'          => ['name' => 'XP the horse gets when a stat goes up', 'default' => 1, 'min' => 0, 'max' => 1000],
            'train_a_1'         => ['name' => 'Stat below 30: chance of +1 (%)', 'default' => 35, 'min' => 1, 'max' => 97],
            'train_a_2'         => ['name' => 'Stat below 30: chance of +2 (%)', 'default' => 25, 'min' => 1, 'max' => 97],
            'train_a_3'         => ['name' => 'Stat below 30: chance of +3 (%)', 'default' => 15, 'min' => 1, 'max' => 97],
            'train_b_1'         => ['name' => 'Stat 30 to 59: chance of +1 (%)', 'default' => 30, 'min' => 1, 'max' => 97],
            'train_b_2'         => ['name' => 'Stat 30 to 59: chance of +2 (%)', 'default' => 15, 'min' => 1, 'max' => 97],
            'train_b_3'         => ['name' => 'Stat 30 to 59: chance of +3 (%)', 'default' => 5, 'min' => 1, 'max' => 97],
            'train_c_1'         => ['name' => 'Stat 60 to 84: chance of +1 (%)', 'default' => 22, 'min' => 1, 'max' => 97],
            'train_c_2'         => ['name' => 'Stat 60 to 84: chance of +2 (%)', 'default' => 7, 'min' => 1, 'max' => 97],
            'train_c_3'         => ['name' => 'Stat 60 to 84: chance of +3 (%)', 'default' => 1, 'min' => 1, 'max' => 97],
            'train_d_1'         => ['name' => 'Stat 85 to 99: chance of +1 (%)', 'default' => 12, 'min' => 1, 'max' => 97],
            'train_d_2'         => ['name' => 'Stat 85 to 99: chance of +2 (%)', 'default' => 2, 'min' => 1, 'max' => 97],
            'train_d_3'         => ['name' => 'Stat 85 to 99: chance of +3 (%)', 'default' => 1, 'min' => 1, 'max' => 97],
        ],
        'Trail Patrols' => [
            'patrol_limit'       => ['name' => 'Patrols a player can have out at once', 'default' => 2, 'min' => 1, 'max' => 20],
            'patrol_group_bonus' => ['name' => 'Extra rewards for each member after the first horse (%)', 'default' => 10, 'min' => 0, 'max' => 100],
        ],
        'Imports' => [
            'import_random_cost' => ['name' => 'Certificates for a random import', 'default' => 3, 'min' => 1, 'max' => 10000],
            'import_custom_cost' => ['name' => 'Certificates for a custom import', 'default' => 8, 'min' => 1, 'max' => 10000],
            'import_markings'    => ['name' => 'Most markings and modifiers on a custom import', 'default' => 3, 'min' => 0, 'max' => 12],
            'import_mutations'   => ['name' => 'Most mutations on a custom import', 'default' => 2, 'min' => 0, 'max' => 10],
            'import_anomalies'   => ['name' => 'Most abnormalities on a custom import', 'default' => 1, 'min' => 0, 'max' => 5],
        ],
    ],

    // Settings that can't add up to more than a number, with why
    'totals' => [
        ['keys' => ['train_a_1', 'train_a_2', 'train_a_3'], 'max' => 99, 'message' => 'The chances for a stat below 30 can add up to 99% at most. What\'s left is the chance of no change.'],
        ['keys' => ['train_b_1', 'train_b_2', 'train_b_3'], 'max' => 99, 'message' => 'The chances for a stat of 30 to 59 can add up to 99% at most. What\'s left is the chance of no change.'],
        ['keys' => ['train_c_1', 'train_c_2', 'train_c_3'], 'max' => 99, 'message' => 'The chances for a stat of 60 to 84 can add up to 99% at most. What\'s left is the chance of no change.'],
        ['keys' => ['train_d_1', 'train_d_2', 'train_d_3'], 'max' => 99, 'message' => 'The chances for a stat of 85 to 99 can add up to 99% at most. What\'s left is the chance of no change.'],
    ],
];
