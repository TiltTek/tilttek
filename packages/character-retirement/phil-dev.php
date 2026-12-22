<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    // The test of a campaign's 5,000 endings covers most of CharacterEndings: with coverage, it takes more than
    // Infection's 10 seconds, and Infection would skip those mutants rather than run them.
    'infection' => ['timeout' => 60],
    'fuzz' => [
        'targets' => [
            'frozen-sheet' => 'tests/Fuzz/frozen-sheet.php',
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
