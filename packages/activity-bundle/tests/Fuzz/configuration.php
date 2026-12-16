<?php

declare(strict_types=1);

/*
 * The fuzz target of an imported configuration, run by `phil-dev fuzz`: any text gives a configuration that writes back
 * as it was read, or is refused with an `InvalidArgumentException`, never another exception; so is its YAML.
 */

use Tilttek\ActivityBundle\Infrastructure\Configuration\ActivityConfiguration;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $configuration = ActivityConfiguration::fromJson($input);
    } catch (InvalidArgumentException) {
        return;
    }

    $json = $configuration->toJson();

    if (ActivityConfiguration::fromJson($json)->toJson() !== $json) {
        throw new LogicException('The configuration written does not read back the same.');
    }

    try {
        $configuration->toYaml();
    } catch (InvalidArgumentException) {
        // Two subscriptions whose names give the same environment variables.
    }
});
$config->setMaxLen(4096);
