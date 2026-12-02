<?php

declare(strict_types=1);

/*
 * The fuzz target of the shelf read from plain values, run by `phil-dev fuzz`: any JSON text gives a shelf or the
 * library's own exception, never another error, and every book of a shelf read is found again under its identifier.
 */

use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\InMemoryBookShelf;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $definitions = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($definitions)) {
        return;
    }

    try {
        $shelf = InMemoryBookShelf::fromArray($definitions);
    } catch (InvalidReadingQuest) {
        return;
    }

    foreach (array_keys($definitions) as $id) {
        if ($shelf->get((string) $id)->id !== (string) $id) {
            throw new LogicException('A book read is not found again under its identifier.');
        }
    }
});
$config->setMaxLen(2_000);
