<?php

declare(strict_types=1);

namespace Tilttek\Predictions\Exception;

use DomainException;
use Tilttek\Predictions\QuestionKey;

/**
 * The counts of a question were asked for before its deadline. The message says nothing of the predictions made so far,
 * not even whether there are any.
 */
final class DeadlineNotReached extends DomainException implements PredictionsException
{
    public static function forCounts(QuestionKey $key): self
    {
        return new self(\sprintf('The question "%s" shows its counts only from its deadline.', $key->value));
    }
}
