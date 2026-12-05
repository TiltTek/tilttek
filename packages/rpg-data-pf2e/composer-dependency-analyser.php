<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The package's declared dependencies, checked against the package installed on its own. The package holds data, not
 * code: tilttek/rpg-systems reads it in production, though only the tests name its classes.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackage('tilttek/rpg-systems', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV]);
