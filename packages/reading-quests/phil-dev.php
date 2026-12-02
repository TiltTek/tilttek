<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'fuzz' => [
        'targets' => [
            'book-shelf' => 'tests/Fuzz/book-shelf.php',
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
    'infection' => [
        'mutators' => [
            // ReadingActivities::between() gives at most one book.read activity per step, so the gain starts at 0 and
            // takes that single quantity: `=` and `+=` give the same figure.
            'Assignment' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$gained \\+= \\$activity->quantity;.*',
                ],
            ],
        ],
    ],
];
