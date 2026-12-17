<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Exception;

use RuntimeException;
use Tilttek\Dice\Exception\CannotRoll;

/**
 * No distribution can be given: an outcome cannot be rolled, the faces carry no value, the input is not one
 * expression, or not one set of dice, or its estimate would roll more dice, or search its groups longer, than the
 * settings allow.
 */
final class CannotCompute extends RuntimeException implements ProbabilityException
{
    public static function cannotRoll(CannotRoll $previous): self
    {
        return new self(\sprintf('An outcome of the expression cannot be rolled: %s', lcfirst($previous->getMessage())), previous: $previous);
    }

    public static function notNumeric(string $name): self
    {
        return new self(\sprintf('The faces of the die "%s" carry no value: they have no distribution.', $name));
    }

    public static function severalExpressions(int $count): self
    {
        return new self(\sprintf('A distribution is that of one expression; the pool holds %d.', $count));
    }

    public static function tooManyRolls(int $limit, int $samples): self
    {
        return new self(\sprintf('The estimate would roll more than %d dice over its %d samples: lower the samples, or raise the roll limit.', $limit, $samples));
    }

    public static function tooMuchGroupWork(int $limit, int $samples): self
    {
        return new self(\sprintf('The estimate would take more than %d steps to search the groups of its %d samples: lower the samples, or raise the group work limit.', $limit, $samples));
    }

    public static function notASet(): self
    {
        return new self('An event is judged on the faces of one set of dice, such as "4d6".');
    }

    public static function notCombined(): self
    {
        return new self('The combinations behind a total are those of one set of dice whose faces add up, such as "2d6" or "3d6r1".');
    }

    public static function tooManyCombinations(int $limit): self
    {
        return new self(\sprintf('The combinations behind the total would take more than %d operations to list: ask for fewer dice, or raise the work limit.', $limit));
    }
}
