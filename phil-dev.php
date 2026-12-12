<?php

declare(strict_types=1);

use Rector\Doctrine\CodeQuality\Rector\Property\ColumnTypeToTypesConstantRector;

/*
 * What phil/dev-tools reads of this monorepo: the globs of its packages, each of which keeps its own paths and
 * exceptions in its own phil-dev.php, and the terms no package names. See vendor/phil/dev-tools/doc/configuration.md
 * for every section.
 */
return [
    // Every class lives in a package; the root keeps only the bootstrap of the test runs.
    'paths' => ['tests'],
    'packages' => ['packages/*'],

    'quiet' => [
        // The locked packages without a release for more than 24 months kept here, as phil keeps them: PHPUnit brings
        // each of them, none is a requirement of a package.
        'ignore' => [
            'phar-io/manifest' => 'Development only: PHPUnit requires it to read the manifest of a PHAR; maintained with PHPUnit, which releases it when its format changes.',
            'phar-io/version' => 'Development only: PHPUnit and phar-io/manifest require it to compare versions; finished, maintained with PHPUnit.',
            'staabm/side-effects-detector' => 'Development only: PHPUnit requires it to tell a test file without side effects; small and finished, released when PHPUnit needs it.',
        ],
    ],

    'deptrac' => [
        // What every library and every domain may use: the default of phil/dev-tools — the Symfony components and
        // contracts, the polyfills and the PSR interfaces — and the Doctrine mapping attributes, which the domain models
        // of the bundles carry; the rest of Doctrine stays outside the domain. The PSR-3 logger interface is named on
        // its own as well: phil/dev-tools allows it to itself by that exact expression, which would otherwise become a
        // layer that only phil/dev-tools may use.
        'default' => [
            '^Symfony\\\\Component\\\\.*',
            '^Symfony\\\\Contracts\\\\.*',
            '^Symfony\\\\Polyfill\\\\.*',
            '^Psr\\\\.*',
            '^Psr\\\\Log\\\\LoggerInterface$',
            '^Doctrine\\\\ORM\\\\Mapping\\\\.*',
        ],
    ],

    'unused' => [
        // The root holds no code of its own, only the packages it develops: composer-unused counts its `php`
        // requirement as a package nothing uses.
        'ignore' => ['php'],
    ],

    'rector' => [
        // The integrations with phil/privacy-bundle, phil/open-badges-bundle and phil/almanac, suggested rather than
        // required and not published yet: Rector cannot load the types they implement or call, and phpstan.neon leaves
        // the same files out. Each skip goes once those packages can be installed here.
        'skip' => [
            'packages/*/src/Infrastructure/Privacy/*',
            'packages/*/tests/Unit/Infrastructure/*PrivacyTest.php',
            'packages/badges-bundle/src/Infrastructure/OpenBadges/*',
            'packages/collections-bundle/src/Infrastructure/Almanac/*',
            'packages/collections-bundle/tests/Unit/Infrastructure/AlmanacDateRuleTest.php',
            'packages/badges-bundle/tests/Unit/Infrastructure/BadgeCredentialsTest.php',
            'packages/quests-bundle/src/Infrastructure/Almanac/*',
            'packages/quests-bundle/tests/Unit/Infrastructure/AlmanacScheduleTest.php',
            // Replacing a column type's name by a constant of `Doctrine\DBAL\Types\Types` would bring DBAL into the
            // domain models, where only the mapping attributes are admitted; the shared configuration skips this rule
            // under its former name.
            ColumnTypeToTypesConstantRector::class => [
                'packages/*/src/Domain/*',
            ],
        ],
    ],

    'docs' => [
        // The French mirrors catch up with the English documentation: their findings are reported, not blocking.
        'translations' => 'advisory',
        // The words that the dictionaries of cspell do not hold: terms of the domain, in English and in French.
        'words' => ['autocâblé', 'monodépôt', 'multiensembles', 'multisets', 'nominable', 'pseudonymisation', 'pseudonymised', 'pseudonymisées', 'relisible', 'requestable'],
    ],
];
