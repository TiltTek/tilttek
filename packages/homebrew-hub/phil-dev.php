<?php

declare(strict_types=1);

use Tilttek\HomebrewHub\Draft;

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['homebrews']],
    'fuzz' => [
        'targets' => [
            'draft-json' => 'tests/Fuzz/draft-json.php',
        ],
    ],
    'infection' => [
        'mutators' => [
            // The number of that version is thrown away: the version only checks and normalises the rules of the draft.
            'IncrementInteger' => ['ignore' => [Draft::class.'::__construct::87']],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
