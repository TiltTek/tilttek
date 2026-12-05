<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['larp', 'LARP', 'HKDF', 'Crockford', 'startable', 'démarrables']],
    'fuzz' => [
        'targets' => [
            'larp-recipe-book' => 'tests/Fuzz/larp-recipe-book.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
