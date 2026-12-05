<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Exception;

use RuntimeException;

/**
 * Another request changed the progress of the participant first: read it again and retry.
 */
final class RulesQuizConflict extends RuntimeException implements RulesQuizExceptionInterface
{
    public static function at(string $quiz, string $participant, int $expected, int $stored): self
    {
        return new self(\sprintf('The progress of "%s" in the rules quiz "%s" is at version %d, not %d.', $participant, $quiz, $stored, $expected));
    }
}
