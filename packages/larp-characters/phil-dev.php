<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['larp', 'LARP', 'articy', 'GNiste']],
    'fuzz' => [
        'targets' => [
            'template' => 'tests/Fuzz/template.php',
            'character' => 'tests/Fuzz/character.php',
            'resume' => 'tests/Fuzz/resume.php',
        ],
        'corpus' => 'tests/Fuzz/corpus',
    ],
    'infection' => [
        'mutators' => [
            // The appendices are only iterated: the keys a spread of named arguments would give them are never read.
            'UnwrapArrayValues' => [
                'ignoreSourceCodeByRegex' => [
                    'return clone ?\\(\\$this, \\[\'appendices\' => array_values\\(\\$appendices\\)\\]\\);',
                ],
            ],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
