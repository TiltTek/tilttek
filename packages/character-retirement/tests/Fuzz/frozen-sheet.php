<?php

declare(strict_types=1);

/*
 * The fuzz target of the frozen sheets a store reads back, run by `phil-dev fuzz`: any JSON document is either refused
 * with the library's own exceptions or gives a frozen sheet that writes back to the same values.
 */

use Tilttek\CharacterRetirement\Exception\CharacterRetirementExceptionInterface;
use Tilttek\CharacterRetirement\FrozenSheet;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $values = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($values)) {
        return;
    }

    try {
        $frozen = FrozenSheet::fromArray($values);
    } catch (CharacterRetirementExceptionInterface) {
        // The refusals the reader promises for a document it cannot read.
        return;
    }

    if (!FrozenSheet::fromArray($frozen->toArray())->sameAs($frozen)) {
        throw new LogicException('A frozen sheet does not read back to the same values.');
    }
});
$config->setMaxLen(4096);
