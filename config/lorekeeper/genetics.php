<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Genetics
    |--------------------------------------------------------------------------
    |
    | The breed's genes, coat names and anomalies, from the Mustang Breed Idea Board.
    | Used by App\Helpers\Genetics to read genotypes, and shown in Fieldguide > Genetics.
    |
    */

    'breed' => 'Lyca Mustang',

    // The shortest and tallest a mustang can be, in hands. The decimal is inches, so 15.3 is followed by 16.0
    'heights' => ['min' => 15.0, 'max' => 20.1],

    // Every locus, in the order its genes are written in a genotype, with the alleles that can sit there.
    // "n" (no copy) is allowed everywhere except extension and agouti.
    'loci' => [
        'extension'    => ['E', 'e'],
        'agouti'       => ['A', 'a'],
        'cream'        => ['Cr', 'prl'],
        'champagne'    => ['Ch'],
        'ochre'        => ['Och'],
        'cherry'       => ['Sc'],
        'smoke'        => ['S'],
        'mushroom'     => ['msf'],
        'grey'         => ['G'],
        'silver'       => ['Z'],
        'flaxen'       => ['f'],
        'tinted'       => ['t'],
        'sooty'        => ['Sty'],
        'pangare'      => ['P'],
        'dun'          => ['Pr', 'D'],
        'roan'         => ['Mr', 'R'],
        'tobiano'      => ['T'],
        'sabino'       => ['Sb'],
        'overo'        => ['O'],
        'white'        => ['W'],
        'leopard'      => ['Lp'],
        'pattern'      => ['PATN1', 'PATN2'],
        'rosal'        => ['rl'],
        'holstein'     => ['Hn'],
        'shepard'      => ['Sh'],
        'osprey'       => ['Osp'],
        'peony'        => ['Py'],
        'monarch'      => ['Kb'],
        'carto'        => ['Ct'],
        'distribution' => ['Str', 'trt'],
    ],

    // Two copies of these are fatal (Lethal White Syndrome), so a foal that gets them is never born
    'lethal' => ['overo' => 'O', 'white' => 'W'],

    // The loci each breeding item can pass on (Passing: Basecoat, Modifier and Mutation).
    // White markings count as modifiers. The base genes (E and A) are always inherited at random.
    // Dun and Primal share a locus but not a group, and so do Roan and Merle, so theirs list the allele too.
    'breeding_groups' => [
        'dilutes'   => ['cream', 'champagne', 'ochre', 'cherry', 'smoke', 'mushroom'],
        'modifiers' => ['grey', 'silver', 'flaxen', 'sooty', 'pangare', 'dun' => ['D'], 'roan' => ['R'], 'tobiano', 'sabino', 'overo', 'white', 'leopard', 'pattern'],
        'mutations' => ['tinted', 'dun' => ['Pr'], 'rosal', 'holstein', 'shepard', 'osprey', 'peony', 'monarch', 'carto', 'roan' => ['Mr'], 'distribution'],
    ],

    // Names for the dilutes, used when a horse has a combination the chart below doesn't name.
    'dilutes' => [
        'CrCr'  => 'Double Cream',
        'Cr'    => 'Cream',
        'Crprl' => 'Cream Pearl',
        'prl'   => 'Pearl',
        'Ch'    => 'Champagne',
        'Och'   => 'Ochre',
        'Sc'    => 'Cherry',
        'S'     => 'Smoke',
        'msf'   => 'Mushroom',
    ],

    // Coat names by dilute, on a [chestnut, bay, black] base. Keys list the dilutes in the order above.
    'coats' => [
        ''          => ['Chestnut', 'Bay', 'Black'],
        'Cr'        => ['Palomino', 'Buckskin', 'Smoky Black'],
        'Och'       => ['Ochre', 'Maple Bay', 'Black Ochre'],
        'Sc'        => ['Cherry', 'Cherry Bay', 'Black Cherry'],
        'S'         => ['Powder', 'Blue Bay', 'Blue Black'],
        'msf'       => ['Mushroom', 'Mushroom Bay', 'Smoky Mushroom'],
        'prl'       => ['Gold Pearl', 'Bay Pearl', 'Black Pearl'],
        'Ch'        => ['Gold Champagne', 'Amber Champagne', 'Classic Champagne'],
        'CrCr'      => ['Cremello', 'Perlino', 'Smoky Cream'],
        'Crprl'     => ['Palomino Pearl', 'Buckskin Pearl', 'Smoky Black Pearl'],

        'Cr Och'    => ['Ochre Palomino', 'Ochre Buckskin', 'Smoky Ochre'],
        'Cr Sc'     => ['Strawberry Red', 'Strawberry Buckskin', 'Smoky Red'],
        'Cr S'      => ['Lavender', 'Lavender Bay', 'Black Lavender'],
        'Cr msf'    => ['Mushroom Palomino', 'Mushroom Buckskin', 'Mushroom Smoky Black'],
        'Cr Ch'     => ['Gold Cream Champagne', 'Amber Cream Champagne', 'Classic Cream Champagne'],

        'CrCr Och'  => ['Ochre Cremello', 'Ochre Perlino', 'Ochre Smoky Cream'],
        'CrCr Sc'   => ['Strawberry Cremello', 'Strawberry Perlino', 'Strawberry Smoky Cream'],
        'CrCr S'    => ['Lilac', 'Lilac Bay', 'Black Lilac'],
        'CrCr msf'  => ['Mushroom Cremello', 'Mushroom Perlino', 'Mushroom Smoky Cream'],
        'CrCr Ch'   => ['Ivory Champagne', 'Amber Ivory Champagne', 'Classic Ivory Champagne'],

        'Crprl Och' => ['Ochre Palomino Pearl', 'Ochre Buckskin Pearl', 'Smoky Ochre Pearl'],
        'Crprl Sc'  => ['Strawberry Pearl', 'Strawberry Buckskin Pearl', 'Smoky Red Pearl'],
        'Crprl S'   => ['Lavender Pearl', 'Lavender Bay Pearl', 'Black Lavender Pearl'],
        'Crprl msf' => ['Mushroom Palomino Pearl', 'Mushroom Buckskin Pearl', 'Mushroom Smoky Black Pearl'],
        'Crprl Ch'  => ['Gold Cream Pearl Champagne', 'Amber Cream Pearl Champagne', 'Classic Cream Pearl Champagne'],

        'prl Och'   => ['Sunny Ochre', 'Mustard Bay', 'Mustard Black'],
        'prl Sc'    => ['Red Pearl', 'Cranberry Bay', 'Black Cherry Pearl'],
        'prl S'     => ['Blue Silver', 'Silver Bay', 'Smoky Silver'],
        'prl msf'   => ['Waxed Chestnut', 'Waxed Bay', 'Waxy Black'],
        'prl Ch'    => ['Gold Pearl Champagne', 'Bay Pearl Champagne', 'Black Pearl Champagne'],

        'Ch Och'    => ['Sienna', 'Sienna Bay', 'Sienna Black'],
        'Ch Sc'     => ['Red Champagne', 'Amber Red Champagne', 'Classic Red Champagne'],
        'Ch S'      => ['Russian Blue', 'Steel Bay', 'Steel'],
        'Ch msf'    => ['Myca', 'Myca Bay', 'Steel Black'],

        'Och Sc'    => ['Rust', 'Rusted Bay', 'Rusted Black'],
        'Och S'     => ['Sage', 'Hunter Bay', 'Nightcap'],
        'Och msf'   => ['Oyster', 'Oyster Bay', 'Black Oyster'],
        'Sc S'      => ['Sherry', 'Sherry Bay', 'Sherry Black'],
        'Sc msf'    => ['Rosegold', 'Rosegold Bay', 'Smoky Rosegold'],
        'S msf'     => ['Flint Chestnut', 'India Bay', 'Blueblack'],
    ],

    // The coat color chart in Fieldguide > Genetics, in the order of the chart on /info/genetics: dilute => its genes.
    // The coat names come from the list above.
    'chart' => [
        'Cream'                  => 'Cr_',
        'Ochre'                  => 'Och_',
        'Cherry'                 => 'Sc_',
        'Smoke'                  => 'S_',
        'Double Cream'           => 'CrCr',
        'Cream Ochre'            => 'Cr_ Och_',
        'Cherry Ochre'           => 'Sc_ Och_',
        'Cream Cherry'           => 'Cr_ Sc_',
        'Cream Pearl'            => 'Crprl',
        'Pearl Ochre'            => 'prlprl Och_',
        'Mushroom Ochre'         => 'msfmsf Och_',
        'Pearl Cherry'           => 'prlprl Sc_',
        'Pearl Smoke'            => 'prlprl S_',
        'Cream Mushroom'         => 'Cr_ msfmsf',
        'Pearl Mushroom'         => 'prlprl msfmsf',
        'Cherry Mushroom'        => 'Sc_ msfmsf',
        'Smoke Mushroom'         => 'S_ msfmsf',
        'Double Cream Mushroom'  => 'CrCr msfmsf',
        'Pearl'                  => 'prlprl',
        'Mushroom'               => 'msfmsf',
        'Smoke Ochre'            => 'S_ Och_',
        'Cream Smoke'            => 'Cr_ S_',
        'Cherry Smoke'           => 'Sc_ S_',
        'Double Cream Ochre'     => 'CrCr Och_',
        'Double Cream Cherry'    => 'CrCr Sc_',
        'Double Cream Smoke'     => 'CrCr S_',
        'Champagne (Ch)'         => 'Ch_',
        'Cream Champagne'        => 'Cr_ Ch_',
        'Pearl Champagne'        => 'prlprl Ch_',
        'Cream Pearl Champagne'  => 'Crprl Ch_',
        'Champagne Ochre'        => 'Ch_ Och_',
        'Champagne Cherry'       => 'Ch_ Sc_',
        'Champagne Smoke'        => 'Ch_ S_',
        'Champagne Mushroom'     => 'Ch_ msfmsf',
        'Double Cream Champagne' => 'CrCr Ch_',
        'Cream Pearl Ochre'      => 'Crprl Och_',
        'Cream Pearl Cherry'     => 'Crprl Sc_',
        'Cream Pearl Smoke'      => 'Crprl S_',
        'Cream Pearl Mushroom'   => 'Crprl msfmsf',
    ],

    // What the Fieldguide says about each gene: name => [how it's written, description]
    'guide' => [
        'Breed-Specific Coat Colors' => [
            'Ochre'    => ['Och', 'A dramatic yellow coat color with unusual dark or light points. It dramatically warms the skin underneath the coat. Smoke and Ochre on the same coat create a gray-greenish color.'],
            'Cherry'   => ['Sc', 'A vivid red tone added to the coat that affects the dark points.'],
            'Smoke'    => ['S', 'A washed out blue tone with notable dark points.'],
            'Mushroom' => ['msf', 'No one is sure how this dilute made its way into a wild north-eastern breed, but it is expressed uniquely in this breed. It dilutes red pigment on chestnut-based horses, turning their coat anywhere from a light, dirty cream to a deep chocolate. Needs two copies to show, otherwise carried.'],
        ],
        'White Markings' => [
            'Tobiano'        => ['T', 'An autosomal dominant white-spotting coat pattern in horses characterized by large, smooth-edged white patches that can cover the whole body save the head groin/flank, and chest.'],
            'Sabino'         => ['Sb', 'Sabino describes a distinct pattern of white spotting with jagged or "powdery" edges that originates from the underside of the horse, covering up to 80% of the coat in this breed. The mark often has speckling and roaning.'],
            'Overo'          => ['O', 'Irregular, jagged white patches on the sides and face, framed by the darker coat color. The white rarely crosses the back, and the legs and tail usually stay dark. Often comes with a bald face and blue eyes.'],
            'Dominant White' => ['W', 'White hair over pink skin, ranging from bold white markings and spotting to a completely white horse. The eyes are usually dark, and only one copy is needed to show.'],
            'Appaloosa'      => ['Lp, PATN1, PATN2', 'Snowflake (nLp), Varnish Roan (LpLp), Leopard (nLp PATN1), Blanket (nLp PATN2), Fewspot (LpLp PATN1PATN1) and Snowcap (LpLp PATN2PATN2). Varnish Roan can appear as a Frosted variant, and Fewspot as a Mottled variant.'],
        ],
        'Modifiers' => [
            'Grey'    => ['G', 'Almost always expressed with dapples in this breed.'],
            'Silver'  => ['Z', 'Dilutes black pigment. A black mane and tail turn silvery gray or flaxen, and a black body turns chocolate brown, often with dapples. Bays keep their reddish body, with a lighter mane and tail. Only shows on bay and black-based coats, otherwise carried.'],
            'Flaxen'  => ['f', 'A recessive gene that lightens the mane/tail on chestnut-based coats only. Needs two copies to show, otherwise carried.'],
            'Sooty'   => ['Sty', 'A distribution of black hairs that originate at the topline, affects any coat color. Can darken up to 80% of the coat in this breed.'],
            'Pangare' => ['P', 'Pale hair around the eyes, muzzle and underside, sometimes reaching the throat, chest, flanks and buttocks. The pale areas range from off-white to light tan, depending on the coat color. Also called "mealy".'],
            'Dun'     => ['D', 'Lightens the body but leaves the points dark. Always comes with a dark stripe down the back, and usually a darker face and legs. Can also add stripes across the shoulders and on the forelegs.'],
            'Roan'    => ['R', 'An even mix of white and colored hairs across the body, which can make the coat look bluish or pinkish. It\'s present from birth and can change with the seasons, but doesn\'t lighten with age like Grey does. Shares a locus with Merle.'],
        ],
        'Mutations' => [
            'Tinted'        => ['t', 'Dark hairs that affect the mane and the base of the tail, in the darkest color of the coat. They appear even where white is touching. Think the opposite of silver and flaxen. Needs two copies to show, alongside Silver or Flaxen.'],
            'Rosal'         => ['rl', 'Needs two copies to show, otherwise carried.'],
            'Primal'        => ['Pr', 'A dramatic expression of dun patterning that shares a loci with (D). It is additionally known as "Tiger Dun" or "Zebra Dun" due to the extensive dun-pattern striping. Dun must be present, (PrD), to show, otherwise carried.'],
            'Holstein'      => ['Hn', 'A "blotching" pattern that only appears on splash, overo or tobiano. It breaks any large white pattern into circular, rounded or clumped shapes, in all areas affected by the white marking.'],
            'Shepard'       => ['Sh', 'A dramatic distribution of light and dark hairs, in a pattern similar to a husky or a wolf. ShSh causes a white underbelly.'],
            'Osprey'        => ['Osp', 'An underbelly white mark, named after the bird of prey. It also darkens the skin on the head underneath the white hair, and can cause yellow eyes or heterochromia. OspOsp must cover 50% of the body.'],
            'Peony'         => ['Py', 'Lightens or "grays" the skin underneath all markings. Notably causes a lavender purple or gray eye color.'],
            'Monarch'       => ['Kb', 'A white marking that looks like a "reverse" splash. It only affects the frame of the horse, not the head or neck, and does not cross areas affected by Overo.'],
            'Carto'         => ['Ct', 'Turns white markings into an outline of their original placement. On nCt, overlapping markings share one outline. On CtCt, they pass through one another and sometimes create filled spaces. With Roan, it creates a hazy roaning frame around the affected area. It has no visible effect on Appaloosa patterns.'],
            'Tortoiseshell' => ['trt', 'All modifiers appear marbled instead of evenly distributed. Needs two copies and Roan (R) to show, otherwise carried. With Merle and Roan (MrR), all coat colors follow the merle pattern instead. Shares a locus with Striped.'],
            'Striped'       => ['Str', 'Creates long stripes that cross the frame. Not to be confused with Dun. Merle and Roan (MrR) must be present to show, otherwise carried. Together with Tortoiseshell (Strtrt), it shows as Tabby. Shares a locus with Tortoiseshell.'],
            'Merle'         => ['Mr', 'Large, dark blotches all around the frame of the body, avoiding the points. Roan must be present, (MrR), to show, otherwise carried. Shares a locus with Roan.'],
        ],
    ],

    // Non-genetic traits, so they aren't part of a genotype and foals don't inherit them.
    'anomalies' => [
        'Chimera'           => 'A mutation caused by the fusing of two embryos in the womb. Causes two genetically possible coats to be present on the same horse.',
        'Vitiligo'          => 'A loss of pigment that leaves pale patches on the skin. It happens when the cells that make pigment stop working, and the patches can spread over time.',
        'Brindle'           => 'Irregular vertical stripes, lighter or darker than the base coat, that are heaviest on the neck, shoulders and hindquarters. The head and legs are less affected. Extremely rare, and sometimes linked to chimerism.',
        'Lacing'            => 'Not hereditary in this breed. Directly linked to sun damage, fungal infections and injuries.',
        'Bend-or Spots'     => 'Random dark spots, from dark red to black, notably common on chestnuts and palominos. They may not appear until the horse is several years old.',
        'Birdcatcher Spots' => 'Small white spots, about the size of a dime to a quarter. They can appear later in life, and sometimes disappear again. They look like scars, but aren\'t caused by damage to the skin.',
        'Heterochromia'     => 'Two eyes of different colors, or more than one color in the same eye.',
        'Wooly'             => 'The mane "ridge" extends into the neck, creating the look of a false lion\'s mane. It matches the color of the mane and is affected by white markings. Appears randomly after an improper shedding of the winter coat. It must appear on the neck, and can include thicker whiskers, a longer beard or ear tufts.',
        'Apollo'            => 'A dramatic freckling that originates from the topline. Freckles appear as the darkest color on the base coat, and affect the skin color underneath.',
        'Bleached'          => 'A sun-bleached lightening of the head and neck, or even down to the withers. This area is slightly lighter than the lightest color on the base coat.',
        'Cloaked'           => 'A random distribution of dark hairs that creates false dark points on one or more of the head, neck, legs or flank. Skin color stays the same as the base coat.',
        'Mosaic'            => 'Some or all white markings are replaced with a different coat color. It can change the dilute, add up to 2 common markings and up to 1 white marking, and add a randomized oddity.',
        'Frost'             => 'Extended mapping, or a hazy distribution of white hair, underneath all white markings. It can be minimal or maximal and doesn\'t have to be uniform, but must extend out of a white marking.',
    ],

    // How rare each trait is, for the set-trait-rarities command: rarity => traits.
    // Traits that aren't listed keep the rarity they have.
    'rarities' => [
        'Common' => [
            'Base Color', 'Cream', 'Ochre', 'Cherry', 'Smoke', 'Mushroom', 'Pearl', 'Champagne',
            'Flaxen', 'Silver', 'Sooty', 'Roan', 'Dun', 'Grey',
            'Rosal', 'Tinted', 'Holstein',
            'Birdcatcher Spots', 'Bend-or Spots', 'Heterochromia', 'Lacing', 'Bleached',
        ],
        'Rare' => [
            'Double Cream', 'Cream Pearl', 'Cream Ochre', 'Cherry Ochre', 'Cream Cherry', 'Pearl Ochre', 'Mushroom Ochre',
            'Pearl Cherry', 'Pearl Smoke', 'Cream Mushroom', 'Pearl Mushroom', 'Cherry Mushroom', 'Pearl Champagne',
            'Smoke Mushroom', 'Smoke Ochre', 'Cream Smoke', 'Cherry Smoke', 'Cream Champagne', 'Champagne Ochre',
            'Champagne Cherry', 'Champagne Smoke', 'Champagne Mushroom',
            'Overo', 'Tobiano', 'Sabino', 'Snowflake', 'Blanket', 'Leopard',
            'Primal', 'Carto', 'Osprey', 'Peony', 'Merle', 'Monarch', 'Shepard', 'Tortoiseshell', 'Striped',
            'Vitiligo', 'Wooly', 'Apollo', 'Chimera', 'Brindle', 'Mosaic', 'Frost', 'Cloaked',
        ],
        'Exceptional' => [
            'Double Cream Mushroom', 'Double Cream Ochre', 'Double Cream Cherry', 'Double Cream Smoke', 'Double Cream Champagne',
            'Cream Pearl Champagne', 'Cream Pearl Ochre', 'Cream Pearl Cherry', 'Cream Pearl Smoke', 'Cream Pearl Mushroom',
            'Dominant White', 'Varnish Roan', 'Varnish Roan (Frosted)', 'Snowcap', 'Fewspot', 'Fewspot (Mottled)',
        ],
    ],

    // Markings any horse can have
    'free_markings' => [
        'Natural White'    => 'Common white markings on the face and lower legs, such as stars, stripes, blazes, socks and stockings.',
        'Somatic'          => 'Minimal expression.',
        'Ermine Spots'     => 'Small dark spots inside a white leg marking, usually just above the hoof.',
        'Dappling'         => 'Light spots surrounded by darker rings, scattered across the coat. They can come and go with the seasons.',
        'Reverse Dappling' => 'The opposite of dappling: dark spots surrounded by lighter rings.',
    ],
];
