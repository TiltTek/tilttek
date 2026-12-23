<?php

declare(strict_types=1);

/*
 * What the shared development tooling reads of this package: its paths and its exceptions to the shared
 * configurations, nothing else.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking'],
    'fuzz' => [
        'targets' => [
            'geometry' => 'tests/Fuzz/geometry.php',
            'journey' => 'tests/Fuzz/journey.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // A crossing over the edge covers more than half the map: its way east is never zero.
            'LessThan' => [
                'ignoreSourceCodeByRegex' => ['.*= \\$eastward < 0'],
            ],
            // A leg the group stands at the end of has nothing left to cover: skipped, or crossed in zero minutes
            // with nothing left to cost, it moves the group the same.
            'GreaterThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => ['.*if \\(\\$position >= \\$legEnd\\) \\{.*'],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
