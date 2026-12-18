<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    // The mutants no test can tell from the original, each with its reason.
    'infection' => [
        'mutators' => [
            // A level is the key of an array: PHP turns the digits of the part into that integer key without the cast.
            'CastInt' => ['ignoreSourceCodeByRegex' => ['.*\\$level = \\(int\\) \\$tally->key->part;']],
        ],
    ],
];
