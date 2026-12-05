<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations. The package
 * holds data, not code: its tests alone are analysed.
 */
return [
    'paths' => ['tests'],
    'docs' => [
        'public' => true,
        'translations' => 'blocking',
        // A heading of the source, copied as the publisher prints it.
        'words' => ['Spellcasting'],
    ],
];
