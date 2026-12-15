<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sightings
    |--------------------------------------------------------------------------
    |
    | The text and choices used when players chase wild mustangs.
    | The pass chance, cooldown and number of weekly sightings are site settings,
    | and can be changed in Admin Panel > Settings > Site Settings.
    |
    */

    // Rolls is how many choices in a row a player must pass to catch the mustang.
    // Each rarity needs at least that many scenarios below.
    'rarities' => [
        'common'      => ['name' => 'Common', 'rolls' => 1],
        'rare'        => ['name' => 'Rare', 'rolls' => 2],
        'exceptional' => ['name' => 'Exceptional', 'rolls' => 3],
    ],

    'sexes'        => ['Mare', 'Stallion'],
    'temperaments' => ['Wild', 'Domestic'],

    'messages' => [
        'pass'    => 'Your quick thinking succeeded – you caught up with the mustang! The pursuit continues…',
        'fail'    => 'Unfortunately, your chase ends here. You couldn\'t make it to the mustang before it got away.',
        'caught'  => 'You managed to net the mustang! With the help of local rangers, you load the wild horse onto a trailer and start to head back to your home facility.',
        // Shown instead of the one above to users without a Facility
        'caught_herd' => 'You managed to net the mustang! With the help of local rangers, you load the wild horse onto a trailer and head out to release it with your herd.',
        'lost'        => 'Someone else caught this mustang before you could reach it.',
        'give_up'     => 'You call off the chase, and the mustang disappears from view.',
    ],

    // Both choices always have the same chance of success.
    // The keys (dusty-meadow etc.) are saved with chases in progress, so change the text freely but leave the keys alone.
    'scenarios' => [
        'common' => [
            'dusty-meadow' => [
                'title'   => 'Dusty Meadow Startle',
                'text'    => 'The mustang trots off when it notices you, weaving through tall grass. Do you follow directly or swing wide to cut it off?',
                'choices' => ['Follow directly', 'Swing wide'],
            ],
            'creekside' => [
                'title'   => 'Creekside Hesitation',
                'text'    => 'The mustang splashes across a shallow creek. Do you cross after it or run along the bank to find a better angle?',
                'choices' => ['Cross after it', 'Run along the bank'],
            ],
            'downward-drift' => [
                'title'   => 'Downward Drift',
                'text'    => 'The mustang wanders down a dusty dune, trying to maneuver itself carefully. Do you seize this opportunity to capture it or do you wait for it to reach level ground?',
                'choices' => ['Seize the opportunity', 'Wait for level ground'],
            ],
            'field-of-spooks' => [
                'title'   => 'Field of Spooks',
                'text'    => 'A powerful gust of wind sends the mustang trotting away. Do you jog after it or wait for it to settle?',
                'choices' => ['Jog after it', 'Wait for it to settle'],
            ],
            'hilltop-watcher' => [
                'title'   => 'Hilltop Watcher',
                'text'    => 'The mustang stands on a low hill, watching you. Do you climb straight up to attempt to net it or circle to approach from the side?',
                'choices' => ['Climb straight up', 'Approach from the side'],
            ],
            'sneaky-slipaway' => [
                'title'   => 'Sneaky Slipaway',
                'text'    => 'The mustang ducks into light brush. Do you follow through the thicket or run around to intercept?',
                'choices' => ['Follow through the thicket', 'Run around'],
            ],
            'shallow-ravine' => [
                'title'   => 'Shallow Ravine Shuffle',
                'text'    => 'The mustang crosses a shallow ravine. Do you take the same path or stay on higher ground for visibility?',
                'choices' => ['Take the same path', 'Stay on higher ground'],
            ],
            'trailhead-tease' => [
                'title'   => 'Trailhead Tease',
                'text'    => 'The mustang trots down a narrow trail. Do you pursue on foot or try to shortcut through open ground?',
                'choices' => ['Pursue on foot', 'Shortcut through open ground'],
            ],
            'rocky-outcrop' => [
                'title'   => 'Rocky Outcrop Peek',
                'text'    => 'The mustang peeks from behind a rocky outcrop. Do you approach quietly or make noise to keep it from bolting?',
                'choices' => ['Approach quietly', 'Make noise'],
            ],
            'waterhole-wander' => [
                'title'   => 'Waterhole Wander',
                'text'    => 'The mustang leaves a waterhole and walks toward open plains. Do you follow slowly or sprint to close the distance?',
                'choices' => ['Follow slowly', 'Sprint to close the distance'],
            ],
        ],
        'rare' => [
            'off-road-canyon' => [
                'title'   => 'Off-Road Canyon Chase',
                'text'    => 'The mustang bolts toward a ravine. Do you continue after it from behind or attempt to cut it off from ahead?',
                'choices' => ['Continue from behind', 'Cut it off from ahead'],
            ],
            'stormfront-sprint' => [
                'title'   => 'Stormfront Sprint',
                'text'    => 'Rain begins to fall as the mustang gallops across open plains. Do you push harder or wait for the storm to slow it?',
                'choices' => ['Push harder', 'Wait for the storm to slow it'],
            ],
            'riverside-gamble' => [
                'title'   => 'Riverside Gamble',
                'text'    => 'The mustang races along a fast-moving creek. Do you stay close or take a rocky shortcut?',
                'choices' => ['Stay close', 'Take the rocky shortcut'],
            ],
            'shady-entrance' => [
                'title'   => 'Shady Entrance',
                'text'    => 'The mustang heads for an obscured opening in the treeline. Do you continue via vehicle or dismount to try following on foot?',
                'choices' => ['Continue via vehicle', 'Follow on foot'],
            ],
            'nightfall-vanish' => [
                'title'   => 'Nightfall Vanish',
                'text'    => 'Dusk falls as the mustang disappears into shadows. Luckily, you have a night-vision camera on you. Do you continue the search or wait until morning?',
                'choices' => ['Continue the search', 'Wait until morning'],
            ],
            'ridgeback-run' => [
                'title'   => 'Ridgeback Run',
                'text'    => 'The mustang charges along a narrow ridge. Do you follow or drop to the lower trail to cut it off?',
                'choices' => ['Follow along the ridge', 'Drop to the lower trail'],
            ],
            'brushfire-drift' => [
                'title'   => 'Brushfire Drift',
                'text'    => 'Smoke from a distant brushfire spooks the mustang into a sprint. Do you chase now or wait for it to tire?',
                'choices' => ['Chase now', 'Wait for it to tire'],
            ],
            'train-track' => [
                'title'   => 'Train Track Tension',
                'text'    => 'The mustang trots along active train tracks. Do you whistle to draw it off or sprint ahead to block its path?',
                'choices' => ['Whistle to draw it off', 'Sprint ahead'],
            ],
            'coyote-scatter' => [
                'title'   => 'Coyote Scatter',
                'text'    => 'A coyote howl spooks the mustang into a sharp turn. Do you follow immediately or wait for the pack to disperse?',
                'choices' => ['Follow immediately', 'Wait for the pack to disperse'],
            ],
            'rapid-relay' => [
                'title'   => 'Rapid Relay',
                'text'    => 'The mustang heads toward a steep series of rapids. A risky shortcut could intercept it – do you take it or stay safe?',
                'choices' => ['Take the shortcut', 'Stay safe'],
            ],
        ],
        'exceptional' => [
            'cliffside-gallop' => [
                'title'   => 'Cliffside Gallop Pursuit',
                'text'    => 'The mustang races along a narrow cliff trail. Do you brave the drop or try to flank from above?',
                'choices' => ['Brave the drop', 'Flank from above'],
            ],
            'wildfire-run' => [
                'title'   => 'Wildfire Run',
                'text'    => 'Flames spread behind the mustang as it flees. Do you cut through smoke or take a longer safe route?',
                'choices' => ['Cut through the smoke', 'Take the safe route'],
            ],
            'slushy-surfer' => [
                'title'   => 'Slushy Surfer',
                'text'    => 'The mustang charges right into an icy body of standing water. Do you risk the ice or circle the shoreline?',
                'choices' => ['Risk the ice', 'Circle the shoreline'],
            ],
            'flash-flood' => [
                'title'   => 'Flash Flood',
                'text'    => 'A flash flood rips through your path of pursuit where the land naturally concaves. Do you descend the slick slope or take to higher ground?',
                'choices' => ['Descend the slick slope', 'Take to higher ground'],
            ],
            'climbing-cousins' => [
                'title'   => 'Climbing Cousins',
                'text'    => 'The mustang climbs a ridge much like a mountain goat. Do you follow quickly without proper gear or wait to see if it turns around?',
                'choices' => ['Follow without gear', 'Wait and see'],
            ],
            'lightning-plains' => [
                'title'   => 'Lightning Plains Charge',
                'text'    => 'Lightning cracks across open plains as the mustang bolts. Do you chase through the storm or wait for a safer moment?',
                'choices' => ['Chase through the storm', 'Wait for a safer moment'],
            ],
            'tight-squeeze' => [
                'title'   => 'Tight Squeeze',
                'text'    => 'The mustang disappears into an extremely narrow passage between two cliffs. Do you enter after it or try to lure it out?',
                'choices' => ['Enter after it', 'Lure it out'],
            ],
            'predator-ridge' => [
                'title'   => 'Predator Ridge Standoff',
                'text'    => 'A mountain lion sounds to have joined your pursuit from afar off. Do you fend off your unwanted competition first or keep your eyes on your target?',
                'choices' => ['Fend off the competition', 'Keep your eyes on the target'],
            ],
            'leap-of-faith' => [
                'title'   => 'Leap of Faith',
                'text'    => 'The mustang prepares to leap from a ridge into a river below. Do you rush to block it or position yourself downstream?',
                'choices' => ['Rush to block it', 'Wait downstream'],
            ],
            'thunderous-pursuit' => [
                'title'   => 'Thunderous Pursuit',
                'text'    => 'Thunder echoes through a canyon as the mustang shifts from gallop to sprint. Do you brave the chaos and hit the gas, or do you ease up?',
                'choices' => ['Hit the gas', 'Ease up'],
            ],
        ],
    ],
];
