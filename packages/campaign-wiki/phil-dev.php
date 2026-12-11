<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['NFKC', 'Orlo', 'entretemps', 'orlo']],
    'infection' => [
        'mutators' => [
            // The names, the blocks and the mentions of a page are only looked up with isset() and keys: a false value
            // holds there as a true one.
            'TrueValue' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$keys = \\[Name::key\\(\\$title\\) => true\\];.*',
                    '.*\\$keys\\[\\$key\\] = true;.*',
                    '.*\\$ids\\[\\$block->id\\] = true;.*',
                    '.*->mentions\\[\\$page->campaign\\]\\[\\$key\\]\\[\\$page->id\\] = true;.*',
                ],
            ],
            // The blocks a reader sees are only walked, never read by their position.
            'UnwrapArrayValues' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$blocks = array_values\\(array_filter\\(\\$page->blocks, .*',
                ],
            ],
            // A name that is not UTF-8 gives the key of an empty name, which no page holds: the guard and the flag
            // change no answer, and the page of a name asked is null either way.
            'PregMatchRemoveFlags' => [
                'ignoreSourceCodeByRegex' => [
                    '.*preg_match\\(.//u., \\$name\\).*',
                ],
            ],
        ],
    ],
    'fuzz' => [
        'targets' => [
            'mentions' => 'tests/Fuzz/mentions.php',
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
