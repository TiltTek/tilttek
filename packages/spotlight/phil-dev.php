<?php

declare(strict_types=1);

use Tilttek\Spotlight\Spotlight;
use Tilttek\Spotlight\Table;

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // An isset() holds for a key whose value is false: the marker true or false tells the same.
            'TrueValue' => ['ignore' => [Table::class.'::__construct']],
            // The two held counts differ here, so `<` and `<=` order the players the same.
            'LessThan' => ['ignore' => [Spotlight::class.'::before']],
        ],
    ],
    'docs' => ['public' => true, 'translations' => 'blocking'],
];
