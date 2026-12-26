<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own.
 *
 * The module of `phil/privacy-bundle` and the adapter of `tilttek/game-night` are required in development only: the bundle
 * registers each when its package is there. `symfony/clock` gives the service `clock`, which the catalogue reads by its
 * name. `ext-intl` formats the plurals of the pages, `phil/ux-kit-bundle` and `symfony/ux-twig-component` draw their
 * recipes: only the templates call them.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['phil/privacy-bundle', 'tilttek/game-night'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnPackages(['phil/ux-kit-bundle', 'symfony/ux-twig-component'], [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackages(['symfony/clock'], [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnExtension('ext-intl', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV]);
