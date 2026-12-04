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
            // A row without a range has a key; the cast only gives the type checker a string.
            'CastString' => [
                'ignoreSourceCodeByRegex' => [
                    '.*: \\(string\\) \\$row->key;.*',
                ],
            ],
            // The figure standing for a cell beyond the band is only ever compared with the limit, and every path from it
            // costs more: one more or less than the limit plus one changes no verdict.
            'DecrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$over = \\$limit \\+ 1;.*',
                ],
            ],
            'IncrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$over = \\$limit \\+ 1;.*',
                ],
            ],
            // The identifiers seen, removed or changed are only looked up with isset(): a false value holds there as a
            // true one.
            'TrueValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$seen\\[\\$schedule->id\\] = true;.*',
                    '.*\\$removed = array_fill_keys\\(\\$ids, true\\);.*',
                    '.*\\$changed = array_fill_keys\\(\\$changed, true\\);.*',
                ],
            ],
        ],
    ],
    'fuzz' => [
        'targets' => [
            'answer-check' => 'tests/Fuzz/answer-check.php',
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
