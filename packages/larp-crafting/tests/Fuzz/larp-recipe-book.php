<?php

declare(strict_types=1);

/*
 * The fuzz target of the recipe book and its rules read from plain values, run by `phil-dev fuzz`: any JSON text gives
 * a book or the library's own exception, never another error, and a book read is written back to the same book.
 */

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\LarpRecipeBook;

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

    try {
        $book = LarpRecipeBook::fromArray($definition);
    } catch (InvalidLarpCrafting) {
        return;
    }

    $written = $book->toArray();

    if (LarpRecipeBook::fromArray($written)->toArray() !== $written) {
        throw new LogicException('A book written back does not read back to the same book.');
    }

    foreach ($book->book->recipes() as $recipe) {
        if ($book->rules($recipe->code)->recipe !== $recipe->code) {
            throw new LogicException('The rules of a recipe name another recipe.');
        }
    }
});
$config->setMaxLen(2_000);
