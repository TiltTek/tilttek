<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own. TwigBundle and TwigComponent
 * are required for the templates of the two pages — the `{% component %}` tag, the `@TilttekSoundboard` namespace —,
 * the Translation and Yaml components for their texts in `translations/`, none of which the analyser reads.
 * phil/ddd-bundle is the shared vocabulary every bundle with a Domain layer requires; its errors come through phil/ddd,
 * which it requires.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['symfony/twig-bundle', 'symfony/ux-twig-component'], [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackages(['phil/ddd-bundle', 'symfony/translation', 'symfony/yaml'], [ErrorType::UNUSED_DEPENDENCY]);
