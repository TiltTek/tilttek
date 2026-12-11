<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['retitrer', 'retitrées']],
    'fuzz' => [
        'targets' => [
            'mentions' => 'tests/Fuzz/mentions.php',
        ],
    ],
    'infection' => [
        'mutators' => [
            // The identifiers seen and the members of the roster are only looked up with isset(): a false value holds
            // there as a true one.
            'TrueValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$ids\\[\\$block->id\\] = true;.*',
                    '.*\\$members\\[\\$person\\] = true;.*',
                ],
            ],
            // The turn of a person who has not written is only compared with the turns of the others, which are never
            // below 0: any figure below 0 gives the same oldest.
            'DecrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$turn = \\$last\\[\\$person\\] \\?\\? -1;.*',
                ],
            ],
            // Both callers walk the blocks with foreach and array_merge(), which number the keys again: only the type
            // of the result, a list, is at stake.
            'UnwrapArrayValues' => [
                'ignoreSourceCodeByRegex' => [
                    '.*return array_values\\(array_filter\\($',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
