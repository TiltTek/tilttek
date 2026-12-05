<?php

declare(strict_types=1);

/*
 * The fuzz target of the coin system read from plain values, run by `phil-dev fuzz`: any JSON text gives a system or
 * the library's own exception, never another error; a system read is written back to the same system, and an amount
 * split into its coins is worth the amount again.
 */

use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $definition = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($definition)) {
        return;
    }

    $amount = $definition['amount'] ?? 0;
    unset($definition['amount']);

    try {
        $system = CoinSystem::fromArray($definition);
    } catch (InvalidLarpEconomy) {
        return;
    }

    $written = $system->toArray();

    if (CoinSystem::fromArray($written)->toArray() !== $written) {
        throw new LogicException('A system written back does not read back to the same system.');
    }

    if (!is_int($amount) || $amount < 0) {
        return;
    }

    try {
        $coins = $system->split($amount);
    } catch (InvalidLarpEconomy) {
        return;
    }

    if ($system->value($coins) !== $amount) {
        throw new LogicException('An amount split into its coins is not worth the amount.');
    }
});
$config->setMaxLen(2_000);
