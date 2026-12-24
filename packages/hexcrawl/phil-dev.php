<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['hexcrawl', 'Peucker', 'Dijkstra']],
    'fuzz' => [
        'targets' => [
            'trace' => 'tests/Fuzz/trace.php',
            'places' => 'tests/Fuzz/places.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
    'infection' => [
        'mutators' => [
            // `Trace::section()`: the two ends of a section lie at distance 0 from it, so measuring them too — from the
            // start or up to the end — never changes the farthest hexagon, and a hexagon at distance 0 never stays,
            // whatever the key it is compared with first.
            'DecrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*for \\(\\$index = \\$start \\+ 1; \\$index < \\$end; \\+\\+\\$index\\) \\{',
                    '.*\\$farthestKey = -1;',
                    // `EncounterZones::triangles()`: a track taken with itself makes a flat triangle, which is left out.
                    '.*\\\\array_slice\\(\\$tracks, \\$index \\+ 1\\),',
                    '.*foreach \\(\\\\array_slice\\(\\$near, \\$place \\+ 1\\) as \\$c\\) \\{',
                ],
            ],
            // The same triangles found from another of their tracks cover the same hexagons.
            'Plus' => [
                'ignoreSourceCodeByRegex' => ['.*foreach \\(\\\\array_slice\\(\\$near, \\$place \\+ 1\\) as \\$c\\) \\{'],
            ],
            'UnwrapArraySlice' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\\\array_slice\\(\\$tracks, \\$index \\+ 1\\),',
                    '.*foreach \\(\\\\array_slice\\(\\$near, \\$place \\+ 1\\) as \\$c\\) \\{',
                ],
            ],
            'IncrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$farthestKey = -1;',
                    // A section that ends where it starts: the length scales the key and the tolerance alike.
                    '.*\\$length = max\\(3 \\* \\$dx \\* \\$dx \\+ \\$dy \\* \\$dy, 1\\);',
                ],
            ],
            'LessThan' => [
                'ignoreSourceCodeByRegex' => [
                    '.*for \\(\\$index = \\$start \\+ 1; \\$index < \\$end; \\+\\+\\$index\\) \\{',
                    // `Bearing::from()`: no whole coordinates but zero, whose two signs are zero, lie at 45° or on the
                    // limit of a diagonal wind.
                    '.*\\$second = \\$isDiagonal \\|\\| \\$along < \\$across .*',
                ],
            ],
            'GreaterThan' => [
                'ignoreSourceCodeByRegex' => ['.*\\$first = \\$isDiagonal \\|\\| \\$along > \\$across .*'],
            ],
            // `Lighthouse::isInSector()`: at half a circle, the two headings are one line and both readings agree.
            'LessThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => ['.*return \\$width <= 180 .*'],
            ],
            // `Border::sideOf()`: the half-line towards the lesser q crosses the border as evenly or oddly.
            'Spaceship' => [
                'ignoreSourceCodeByRegex' => ['.*&& \\(Plane::turn\\(\\$from, \\$to, \\$place\\) <=> 0\\) === \\(\\$to->r <=> \\$from->r\\)\\) \\{'],
            ],
            // `Spacing::sites()`: the key of the hexagon only settles two equal hashes, and keeps the rank a string.
            'ConcatOperandRemoval' => [
                'ignoreSourceCodeByRegex' => ['.*\\$ranked\\[\\$rank\\.\\$key\\] = \\$candidate;'],
            ],
            // `Trace::distanceKey()`: a hexagon whose projection falls on the end lies as far from the segment as from
            // the end.
            'GreaterThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => [
                    '.*if \\(\\$along >= \\$length\\) \\{',
                    '.*\\$isDiagonal = 4 \\* \\$along \\* \\$across >= .*',
                ],
            ],
        ],
    ],
];
