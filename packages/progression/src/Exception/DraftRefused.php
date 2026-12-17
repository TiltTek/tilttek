<?php

declare(strict_types=1);

namespace Tilttek\Progression\Exception;

use DomainException;
use Tilttek\Progression\Build\Problem;

/**
 * A draft the game master cannot apply: a trial character, or a build that does not hold together, with its problems.
 */
final class DraftRefused extends DomainException implements ProgressionException
{
    /**
     * @param list<Problem> $problems
     */
    public function __construct(string $message, public readonly array $problems = [])
    {
        parent::__construct($message);
    }

    public static function trial(string $draft): self
    {
        return new self(\sprintf('Draft "%s" is a trial character: it is never applied.', $draft), []);
    }

    /**
     * @param non-empty-list<Problem> $problems
     */
    public static function flawed(string $draft, array $problems): self
    {
        return new self(\sprintf('Draft "%s" does not hold together: %s', $draft, implode(' ', array_map(static fn (Problem $problem): string => $problem->message, $problems))), $problems);
    }
}
