<?php

declare(strict_types=1);

/*
 * What phil/dev-tools reads of this package: its paths and its exceptions to the shared configurations.
 */
return [
    'paths' => ['src', 'tests'],
    'deptrac' => [
        // phil/privacy-bundle is an optional integration, suggested rather than required: the infrastructure that
        // implements it and the bundle class that wires it see its layers, as they would see them from require-dev,
        // and the rest of the bundle still does not.
        'ruleset' => [
            'TilttekActivityBundleInfrastructure' => [
                'TilttekActivityBundleDomain',
                'TilttekActivityBundleApplication',
                'DefaultAllowed',
                'Forbidden',
                'PhilResource',
                'PhilUrl',
                'TilttekActivity',
                'PhilPrivacyBundleDomain',
                'PhilPrivacyBundleApplication',
                'PhilPrivacyBundleInfrastructure',
                'PhilPrivacyBundle',
            ],
            'TilttekActivityBundle' => [
                'TilttekActivityBundleDomain',
                'TilttekActivityBundleApplication',
                'TilttekActivityBundleInfrastructure',
                'DefaultAllowed',
                'Forbidden',
                'PhilResource',
                'TilttekActivity',
                'PhilPrivacyBundleDomain',
                'PhilPrivacyBundleApplication',
                'PhilPrivacyBundleInfrastructure',
                'PhilPrivacyBundle',
            ],
        ],
    ],
    'fuzz' => [
        'targets' => [
            'activity-configuration' => 'tests/Fuzz/configuration.php',
        ],
    ],
    'infection' => [
        'mutators' => [
            // The import reads one byte past the limit so that ActivityConfiguration::fromJson() sees a file too large;
            // two bytes past it are refused all the same. The handler of a delivery reads the first entry from its
            // position on: of two entries read, the second is later than the position and sends nothing.
            'IncrementInteger' => ['ignoreSourceCodeByRegex' => [
                '.*file_get_contents\\(\\$file, length: ActivityConfiguration::MAX_BYTES \\+ 1\\).*',
                '.*\\$this->log->read\\(\\$delivery->position - 1, 1, Filter::all\\(\\)\\).*',
            ]],
        ],
    ],
    'phpstan' => [
        // The fuzz targets run inside nikic/php-fuzzer, which gives them `$config` and its classes.
        'excludePaths' => ['tests/Fuzz/*'],
        'ignoreErrors' => [
            // à corriger : new Schema() est interne à DBAL, les tests de schéma doivent passer par un SchemaManager ou une SchemaConfig.
            ['identifier' => 'method.internal', 'path' => 'tests/Unit/Infrastructure/ActivitySchemaListenerTest.php', 'count' => 2],
            // à corriger : new Schema() est interne à DBAL, les tests de schéma doivent passer par un SchemaManager ou une SchemaConfig.
            ['identifier' => 'method.internal', 'path' => 'tests/Unit/Infrastructure/Database.php', 'count' => 1],
            // à corriger : API de schéma DBAL dépréciée dans les tests (getColumns(), getName(), getPrimaryKey(), isUnique()).
            ['identifier' => 'method.deprecated', 'path' => 'tests/Unit/Infrastructure/DbalActivityLogTest.php', 'count' => 11],
            // à corriger : getName()/getObjectName() appelées sur des classes internes de DBAL dans les tests.
            ['identifier' => 'method.internalClass', 'path' => 'tests/Unit/Infrastructure/DbalActivityLogTest.php', 'count' => 2],
            // à corriger : new Schema() est interne à DBAL, les tests de schéma doivent passer par un SchemaManager ou une SchemaConfig.
            ['identifier' => 'method.internal', 'path' => 'tests/Unit/Infrastructure/DbalActivityLogTest.php', 'count' => 1],
        ],
    ],
    'docs' => ['public' => true, 'words' => ['InnoDB', 'autoconfigurés']],
];
