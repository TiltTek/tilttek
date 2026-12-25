<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own.
 *
 * The module of `phil/privacy-bundle` is required in development only and suggested: the bundle registers it when the
 * package is there. `symfony/clock` is what gives the application the PSR-20 clock the services ask for: no class of the
 * bundle names it.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['phil/privacy-bundle'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnPackage('symfony/clock', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV]);
