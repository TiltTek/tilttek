<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own.
 *
 * The module of `phil/privacy-bundle` is required in development only and suggested: the bundle registers it when the
 * package is there. `symfony/clock` gives the service `clock`, `ext-intl` formats the plurals of the pages, and
 * `phil/ux-kit-bundle` and `symfony/ux-twig-component` draw their recipes: only the container and the templates call them.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['phil/privacy-bundle'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnPackages(['phil/ux-kit-bundle', 'symfony/ux-twig-component', 'symfony/clock'], [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnExtension('ext-intl', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV]);
