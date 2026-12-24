<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'docs' => ['public' => true],
    'paths' => ['src', 'tests'],
    'fuzz' => [
        'targets' => [
            'stored-book' => 'tests/Fuzz/stored-book.php',
        ],
    ],
    'infection' => [
        'mutators' => [
            // `Bundle::build()` of Symfony does nothing: the call is only there for a parent that one day would.
            'MethodCallRemoval' => ['ignoreSourceCodeByRegex' => ['.*parent::build\\(\\$container\\);']],
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
