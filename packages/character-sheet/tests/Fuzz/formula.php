<?php

declare(strict_types=1);

/*
 * The fuzz target of the formulas, run by `phil-dev fuzz`: any text is either refused with the library's own exceptions
 * or gives a formula whose canonical text reads back to the same canonical text and computes the same value.
 */

use Tilttek\CharacterSheet\Exception\CharacterSheetException;
use Tilttek\CharacterSheet\Formula;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $formula = Formula::parse($input);
    } catch (CharacterSheetException) {
        // The refusals the parser promises for a text it cannot read.
        return;
    }

    $again = Formula::parse($formula->canonical());
    if ($again->canonical() !== $formula->canonical() || $again->names !== $formula->names) {
        throw new LogicException(sprintf('The canonical text of "%s" does not read back to itself.', $input));
    }

    $values = array_fill_keys($formula->names, 7);

    try {
        $value = $formula->evaluate($values);
    } catch (CharacterSheetException) {
        return;
    }

    if ($again->evaluate($values) !== $value) {
        throw new LogicException(sprintf('The canonical text of "%s" computes another value.', $input));
    }
});
$config->setMaxLen(Formula::MAX_LENGTH + 16);
