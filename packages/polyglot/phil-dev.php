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
            'message' => 'tests/Fuzz/message.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // The content of a message is checked UTF-8 when the message is made, and the repetitions of the regular
            // expression are possessive, so that no length exhausts its stack: the replacement never fails, and
            // its result is a string with or without the cast PHPStan asks for.
            'CastString' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$text = \\(string\\) preg_replace_callback\\(.*',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
