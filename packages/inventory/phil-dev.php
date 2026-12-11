<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'deptrac' => [
        // The core is plain PHP on its requirements; the integration with tilttek/character-sheet, suggested, is a layer
        // of its own that alone sees it.
        'layers' => [
            'TilttekInventory' => '^Tilttek\\\\Inventory\\\\(?!CharacterSheet\\\\).*',
            'TilttekInventoryCharacterSheet' => '^Tilttek\\\\Inventory\\\\CharacterSheet\\\\.*',
        ],
        'ruleset' => [
            'TilttekInventory' => ['DefaultAllowed', 'PhilResource'],
            'TilttekInventoryCharacterSheet' => ['TilttekInventory', 'DefaultAllowed', 'PhilResource', 'TilttekCharacterSheet'],
        ],
    ],
    'docs' => ['public' => true, 'translations' => 'blocking', 'words' => ['nullables']],
];
