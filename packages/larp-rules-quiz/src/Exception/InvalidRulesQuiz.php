<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A rules quiz, one of its questions or an identifier is out of its shape or its bounds.
 */
final class InvalidRulesQuiz extends InvalidArgumentException implements RulesQuizExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
