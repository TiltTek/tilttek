<?php

declare(strict_types=1);

use Tilttek\PlayerKnowledge\Knowledge;

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['retitre', 'retitrer', 'retitrés']],
    'fuzz' => [
        'targets' => [
            'knower-key' => 'tests/Fuzz/knower-key.php',
        ],
    ],
    'infection' => [
        'mutators' => [
            // These maps are read for their keys only, with isset(): the marker true or false tells the same.
            'TrueValue' => ['ignore' => [Knowledge::class.'::keep']],
        ],
    ],
    'phpstan' => [
        // The fuzz target runs inside nikic/php-fuzzer, which gives it `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
    ],
];
