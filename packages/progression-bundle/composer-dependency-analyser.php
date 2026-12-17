<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own. The optional integrations —
 * the schema listener on the ORM, the commands on the console, the Twig functions — are required in development only
 * and suggested: the bundle registers each only when its package is installed.
 *
 * `phil/privacy-bundle` is an optional integration, only suggested: the bundle registers the privacy module only when
 * it is there, and its tests, like the privacy bundle in the test kernel, are skipped when it is not. Its classes are
 * unknown to the bundle installed on its own.
 *
 * `symfony/lock` is required though only the tests name its classes: the library's `SymfonySharedStreakLock`, which the
 * bundle wires on every Doctrine store, runs on it, and the library only suggests it.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['doctrine/orm', 'symfony/console', 'twig/twig'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnPackages(['symfony/lock'], [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreUnknownClassesRegex('~^Phil\\\\PrivacyBundle\\\\~');
