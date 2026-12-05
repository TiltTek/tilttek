<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;

/**
 * The identifiers the library takes: a quiz, a version of the rules, a question, a topic, a section of the rules and
 * a participant.
 *
 * @internal
 */
final class Identifier
{
    public const int MAX_LENGTH = 128;

    private const string PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_.:@-]{0,127}$/D';

    private function __construct()
    {
    }

    /**
     * @throws InvalidRulesQuiz
     */
    public static function check(string $value, string $what): string
    {
        if (1 !== preg_match(self::PATTERN, $value)) {
            throw InvalidRulesQuiz::because(\sprintf('The identifier of a %s is 1 to %d letters, digits, "_", ".", ":", "@" or "-", starting with a letter or a digit.', $what, self::MAX_LENGTH));
        }

        return $value;
    }
}
