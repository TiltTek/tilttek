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
            'announcement' => 'tests/Fuzz/announcement.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // A slot that ends exactly at the end of the UTC week, cut there, adds an empty interval: it shares no
            // minute, so cutting at the end or only past it counts the same.
            'GreaterThan' => [
                'ignoreSourceCodeByRegex' => ['.*if \\(\\$end > self::MINUTES_PER_WEEK\\) \\{.*'],
            ],
            // Two intervals that only touch, merged or kept apart, share the same minutes with any other.
            'LessThanOrEqualTo' => [
                'ignoreSourceCodeByRegex' => ['.*\\$start <= \\$merged\\[\\$last\\]\\[1\\].*'],
            ],
            // The regular expression keeps two digits for each part: PHP multiplies and adds the numeric strings as
            // the integers they are, with or without the cast PHPStan asks for.
            'CastInt' => [
                'ignoreSourceCodeByRegex' => ['.*return \\(int\\) \\$parts\\[\'hours\'\\] \\* 60 \\+ \\(int\\) \\$parts\\[\'minutes\'\\];.*'],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
