<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'docs' => ['public' => true, 'words' => ['aliasée', 'pseudonymisée']],
    'paths' => ['src', 'tests'],
    'infection' => [
        'mutators' => [
            // The sequences of the entries start at 1: the export reading after -1 reads the same entries as after 0.
            'DecrementInteger' => [
                'ignoreSourceCodeByRegex' => [
                    '.*\\$after = 0;.*',
                ],
            ],
        ],
    ],
];
