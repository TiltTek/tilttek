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
            'token-template' => 'tests/Fuzz/token-template.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // In doubled units, the inner radius of a ring has the parity of the side and the distance of a row from the
            // centre the other one: they are never equal, and strictly less or less or equal gives the same rows.
            'LessThan' => [
                'ignoreSourceCodeByRegex' => [
                    '.*if \\(\\$inner \\* \\$inner < \\$dy \\* \\$dy\\) \\{.*',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
