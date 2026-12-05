<?php

declare(strict_types=1);

/*
 * The fuzz target of the rules quiz read from plain values, run by `phil-dev fuzz`: any JSON text gives a quiz or the
 * library's own exception, never another error, and every question of a quiz read is found again under its
 * identifier, with a draw that holds each mandatory question.
 */

use Tilttek\LarpRulesQuiz\Drawer;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Memory;
use Tilttek\LarpRulesQuiz\RulesQuiz;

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
        $quiz = RulesQuiz::fromArray('fuzz', $definition);
    } catch (InvalidRulesQuiz) {
        return;
    }

    foreach (array_keys($quiz->questions) as $id) {
        if ($quiz->question((string) $id)->id() !== (string) $id) {
            throw new LogicException('A question read is not found again under its identifier.');
        }
    }

    $drawn = new Drawer()->draw($quiz, Memory::empty());

    if (count($drawn) !== $quiz->draw || [] !== array_diff($quiz->mandatory, $drawn)) {
        throw new LogicException('A draw misses its count or a mandatory question.');
    }
});
$config->setMaxLen(2_000);
