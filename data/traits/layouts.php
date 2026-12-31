<?php

/*
 | What the fill-trait-layouts command writes for each trait.
 |
 | genes:       shown after the name in the title
 | allele:      the genes the trait uses
 | locus:       the genes it shares a locus with, or left out if there are none
 | effects:     Eyes, Mane & Tail, Skin and Hooves. Ones left out say "To be added"
 | description: a sentence or two
 | notes:       more bullets under the description
 | min, max:    the two pictures, as [address, text under it]. Ones left out use the plain horse
 |
 | Text can use HTML.
 */

$lavender = '<span class="hex hex-only subtext">#8775A2</span> lavender';
$blue = '<span class="hex hex-only subtext">#5582D1</span> blue';
$patterns = 'PATN1 and PATN2 share a locus';

return [
    'White Markings' => [
        'Tobiano' => [
            'genes'       => 'T_',
            'allele'      => 'T',
            'effects'     => [
                'Eyes'            => 'Optionally '.$blue.' or '.$lavender,
                'Mane &amp; Tail' => 'White where touching',
                'Skin'            => 'Pink underneath white patches',
                'Hooves'          => 'Tan/light gray where touching',
            ],
            'description' => 'The tobiano gene produces white-haired, pink-skinned patches on a base coat color, identified by large, smooth-edged shapes that generally avoid the chest, head/ears, and groin/flank area.',
            'max'         => ['https://i.imgur.com/jZNApX2.png', 'Bay Tobiano (Ee Aa TT)'],
        ],
        'Sabino' => [
            'genes'       => 'Sb_',
            'allele'      => 'Sb',
            'description' => 'A distinct pattern of white spotting with jagged or &ldquo;powdery&rdquo; edges that starts from the underside of the horse, covering up to 80% of the coat in this breed. The mark often has speckling and roaning.',
        ],
        'Overo' => [
            'genes'       => 'O_',
            'allele'      => 'O',
            'effects'     => ['Eyes' => 'Often '.$blue, 'Mane &amp; Tail' => 'Tail usually stays dark'],
            'description' => 'Irregular, jagged white patches on the sides and face, framed by the darker coat color. The white rarely crosses the back, and the legs and tail usually stay dark. It often comes with a bald face.',
        ],
        'Dominant White' => [
            'genes'       => 'W_',
            'allele'      => 'W',
            'effects'     => ['Eyes' => 'Usually dark', 'Skin' => 'Pink underneath white hair'],
            'description' => 'White hair over pink skin, ranging from bold white markings and spotting to a completely white horse. Only one copy is needed to show.',
        ],
        'Appaloosa' => [
            'genes'       => 'Lp, PATN1, PATN2',
            'allele'      => 'Lp, PATN1, PATN2',
            'locus'       => $patterns,
            'description' => 'A group of spotted patterns. Lp has to be present for any of them to show, and PATN1 or PATN2 decides which one appears.',
            'notes'       => ['nLp: Snowflake', 'nLp PATN1: Leopard', 'nLp PATN2: Blanket', 'LpLp: Varnish Roan', 'LpLp PATN1PATN1: Fewspot', 'LpLp PATN2PATN2: Snowcap'],
        ],
        'Snowflake' => [
            'genes'       => 'nLp',
            'allele'      => 'Lp',
            'description' => 'An Appaloosa pattern of small white flecks and spots scattered across a darker coat.',
        ],
        'Varnish Roan' => [
            'genes'       => 'LpLp',
            'allele'      => 'Lp',
            'description' => 'An Appaloosa pattern that mixes white hairs through the coat, while the bonier areas, such as the face, hips and legs, stay darker.',
        ],
        'Varnish Roan (Frosted)' => [
            'genes'       => 'LpLp',
            'allele'      => 'Lp',
            'description' => 'A variant of Varnish Roan, an Appaloosa pattern that mixes white hairs through the coat.',
        ],
        'Leopard' => [
            'genes'       => 'nLp PATN1',
            'allele'      => 'Lp, PATN1',
            'locus'       => $patterns,
            'description' => 'An Appaloosa pattern with a white coat and dark spots over the whole body.',
        ],
        'Blanket' => [
            'genes'       => 'nLp PATN2',
            'allele'      => 'Lp, PATN2',
            'locus'       => $patterns,
            'description' => 'An Appaloosa pattern with a white area over the hips and hindquarters, usually with dark spots inside it.',
        ],
        'Fewspot' => [
            'genes'       => 'LpLp PATN1PATN1',
            'allele'      => 'Lp, PATN1',
            'locus'       => $patterns,
            'description' => 'An Appaloosa pattern with a mostly white coat and few or no spots.',
        ],
        'Fewspot (Mottled)' => [
            'genes'       => 'LpLp PATN1PATN1',
            'allele'      => 'Lp, PATN1',
            'locus'       => $patterns,
            'description' => 'A variant of Fewspot, an Appaloosa pattern with a mostly white coat and few or no spots.',
        ],
        'Snowcap' => [
            'genes'       => 'LpLp PATN2PATN2',
            'allele'      => 'Lp, PATN2',
            'locus'       => $patterns,
            'description' => 'An Appaloosa pattern with a white area over the hips and hindquarters that has few or no spots inside it.',
        ],
    ],

    'Modifiers' => [
        'Grey' => [
            'genes'       => 'G_',
            'allele'      => 'G',
            'description' => 'Gradually lightens the coat with age. Almost always expressed with dapples in this breed.',
        ],
        'Flaxen' => [
            'genes'       => 'f_',
            'allele'      => 'f',
            'effects'     => ['Mane &amp; Tail' => 'Lightened, on chestnut-based coats only'],
            'description' => 'A recessive gene that lightens the mane and tail on chestnut-based coats only. Needs two copies to show, otherwise carried.',
        ],
        'Silver' => [
            'genes'       => 'Z_',
            'allele'      => 'Z',
            'effects'     => ['Mane &amp; Tail' => 'Silvery gray or flaxen'],
            'description' => 'Dilutes black pigment. A black body turns chocolate brown, often with dapples. Bays keep their reddish body, with a lighter mane and tail. Only shows on bay and black-based coats, otherwise carried.',
        ],
        'Sooty' => [
            'genes'       => 'Sty_',
            'allele'      => 'Sty',
            'description' => 'A distribution of black hairs that starts at the topline and affects any coat color. Can darken up to 80% of the coat in this breed.',
        ],
        'Pangare' => [
            'genes'       => 'P_',
            'allele'      => 'P',
            'description' => 'Pale hair around the eyes, muzzle and underside, sometimes reaching the throat, chest, flanks and buttocks. The pale areas range from off-white to light tan, depending on the coat color. Also called &ldquo;mealy&rdquo;.',
        ],
        'Dun' => [
            'genes'       => 'D_',
            'allele'      => 'D',
            'locus'       => 'Shared with Primal (Pr)',
            'effects'     => ['Mane &amp; Tail' => 'Stay dark'],
            'description' => 'Lightens the body but leaves the points dark. Always comes with a dark stripe down the back, and usually a darker face and legs. Can also add stripes across the shoulders and on the forelegs.',
        ],
        'Roan' => [
            'genes'       => 'Rn_',
            'allele'      => 'Rn',
            'description' => 'An even mix of white and colored hairs across the body, which can make the coat look bluish or pinkish. It is present from birth and can change with the seasons, but doesn\'t lighten with age like Grey does.',
        ],
    ],

    'Mutations' => [
        'Holstein' => [
            'genes'       => 'Hn_',
            'allele'      => 'Hn',
            'description' => 'A &ldquo;blotching&rdquo; pattern that only appears on splash, overo, or tobiano. Disrupts any large white pattern into a circular, rounded, or &ldquo;clumped&rdquo; pattern.',
            'notes'       => ['Appears on all white markings, including free white.'],
        ],
        'Tinted' => [
            'genes'       => 't_',
            'allele'      => 't',
            'effects'     => ['Mane &amp; Tail' => 'Darkest color in the coat, on the mane and base of the tail'],
            'description' => 'Dark hairs that affect the mane and base of the tail. The darkest color in the coat, regardless of the color of the mane or tail. Appears even where white is touching. Think the opposite of silver/flaxen.',
            'notes'       => [
                'Must be homozygous to show.',
                'Locus placement is directly after these genes: Z_ &gt; f_ &gt; t_',
                'ZZ tt = Tinted silver',
                'ff tt = Tinted flaxen',
                'nf nt = carries tinted flaxen',
                'tt (without Silver/Flaxen) = carries tinted',
            ],
        ],
        'Rosal' => [
            'genes'       => 'rl_',
            'allele'      => 'rl',
            'description' => 'Needs two copies to show, otherwise carried.',
        ],
        'Primal' => [
            'genes'       => 'Pr_',
            'allele'      => 'Pr',
            'locus'       => 'Shared with Dun (D)',
            'description' => 'A dramatic expression of dun patterning. It is additionally known as &ldquo;Tiger Dun&rdquo; or &ldquo;Zebra Dun&rdquo; due to the extensive dun-pattern striping.',
            'notes'       => ['Dun must be present (PrD) to show, otherwise carried.'],
        ],
        'Shepard' => [
            'genes'       => 'Sh_',
            'allele'      => 'Sh',
            'description' => 'A dramatic distribution of light and dark hairs following a pattern similar to a husky or a wolf.',
            'notes'       => ['ShSh causes white underbelly.'],
        ],
        'Osprey' => [
            'genes'       => 'Osp_',
            'allele'      => 'Osp',
            'effects'     => ['Eyes' => 'Optionally yellow or heterochromia', 'Skin' => 'Darkened on the head, underneath the white hair'],
            'description' => 'An underbelly white mark with a name inspired by the predatory bird. Also causes a darkening of the skin on the head underneath the white hair.',
            'notes'       => ['OspOsp must cover 50% of the body.'],
        ],
        'Peony' => [
            'genes'       => 'Py_',
            'allele'      => 'Py',
            'effects'     => ['Eyes' => $lavender.' purple or gray', 'Skin' => 'Lightened or &ldquo;grayed&rdquo; underneath all markings'],
            'description' => 'Causes a lightening or &ldquo;graying&rdquo; of the skin underneath all markings. Notably causes a lavender purple or gray eye color.',
        ],
        'Monarch' => [
            'genes'       => 'Kb_',
            'allele'      => 'Kb',
            'description' => 'A strange marking that causes a white marking that looks like a &ldquo;reverse&rdquo; splash. Only affects the frame of the horse, not crossing areas affected by Overo.',
            'notes'       => ['Head/neck excluded.'],
        ],
        'Carto' => [
            'genes'       => 'Ct_',
            'allele'      => 'Ct',
            'description' => 'White markings turn into an &ldquo;outline&rdquo; of their original placement. Overlapping markings will not overlap on nCt, and prefer an outline of all markings, but on a CtCt horse, they will go through one another and sometimes create &ldquo;filled&rdquo; spaces. This is a marking with very diverse expressions.',
            'notes'       => [
                'With Lp/patn: No effect/not visible. Will be listed as &ldquo;carried&rdquo; in the Phenotype.',
                'With Roan: Will create a hazy roaning frame around the area where roan affects the coat.',
            ],
        ],
        'Tortoiseshell' => [
            'genes'       => 'trttrt',
            'allele'      => 'trt',
            'locus'       => 'Shared with Merle (Mr) and Striped (Str)',
            'description' => 'All present modifiers present &ldquo;marbled&rdquo; instead of even distributions of color.',
            'notes'       => ['Must be homozygous to show.', 'With Merle (Mrtrt): Causes all coat color distributions to follow the pattern of merle.'],
        ],
        'Striped' => [
            'genes'       => 'Str_',
            'allele'      => 'Str',
            'locus'       => 'Shared with Merle (Mr) and Tortoiseshell (trt)',
            'description' => 'Causes a striping, not to be confused with Dun, that creates long stripes that cross the frame.',
        ],
        'Merle' => [
            'genes'       => 'Mr_',
            'allele'      => 'Mr',
            'locus'       => 'Shared with Striped (Str) and Tortoiseshell (trt)',
            'effects'     => ['Mane &amp; Tail' => 'Only affected on MrMr'],
            'description' => 'Dark, large &ldquo;blotches&rdquo; appear all around the frame of the body, avoiding points.',
            'notes'       => ['Dominant expression (MrMr) affects the head, mane, tail, and legs.'],
        ],
    ],
];
