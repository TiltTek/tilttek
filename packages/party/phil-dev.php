<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'infection' => [
        'mutators' => [
            // The lines are numbered from 1: at the limit exactly, the mutant removes the lines through number 0, none.
            'GreaterThan' => [
                'ignoreSourceCodeByRegex' => ['.*\\$number > \\$this->limits->ledgerPerParty.*'],
            ],
        ],
    ],
];
