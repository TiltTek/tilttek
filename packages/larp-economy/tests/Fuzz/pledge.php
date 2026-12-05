<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a pledge, run by `phil-dev fuzz`: any JSON text gives a pledge or the
 * library's own exception, never another error, and a pledge read is written back to the same form.
 */

use Tilttek\LarpEconomy\Donation\Pledge;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $stored = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($stored)) {
        return;
    }

    try {
        $pledge = Pledge::fromArray($stored);
    } catch (InvalidLarpEconomy) {
        return;
    }

    $written = $pledge->toArray();
    ksort($written);
    ksort($stored);

    if ($written !== $stored) {
        throw new LogicException('A pledge read is not written back to the same form.');
    }
});
$config->setMaxLen(2_000);
