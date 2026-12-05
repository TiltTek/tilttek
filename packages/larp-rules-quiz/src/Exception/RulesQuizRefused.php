<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Exception;

use DomainException;

/**
 * A move the state of the participant does not allow: an unknown quiz, no attempt open, or rules changed since the
 * attempt began.
 */
final class RulesQuizRefused extends DomainException implements RulesQuizExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public static function unknownQuiz(string $quiz): self
    {
        return new self(\sprintf('No rules quiz has the identifier "%s".', $quiz));
    }
}
