<?php

declare(strict_types=1);

/*
 * The fuzz target of the answer check, run by `phil-dev fuzz`: any two texts, split at the first line break, give a
 * verdict without an error; a text compared with itself is exact as soon as it holds a letter or a digit, and an exact
 * verdict always goes both ways.
 */

use Tilttek\Flashcards\AnswerCheck;
use Tilttek\Flashcards\Verdict;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $check = new AnswerCheck();
    [$typed, $expected] = array_pad(explode("\n", $input, 2), 2, '');
    $verdict = $check->check($typed, $expected);

    if (Verdict::Exact === $verdict && Verdict::Exact !== $check->check($expected, $typed)) {
        throw new LogicException('An exact verdict does not go both ways.');
    }

    $words = mb_check_encoding($expected, 'UTF-8') && 1 === preg_match('/[\p{L}\p{N}]/u', $expected);

    if ($words && Verdict::Exact !== $check->check($expected, $expected)) {
        throw new LogicException('A text compared with itself is not exact.');
    }
});
$config->setMaxLen(600);
