<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Exception;

use DomainException;

/**
 * A change the contest does not allow now. The reason is the key of the text the pages show.
 */
final class ContestRefused extends DomainException
{
    public function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function taken(string $id): self
    {
        return new self('taken', \sprintf('A contest already has the identifier "%s".', $id));
    }

    public static function closed(): self
    {
        return new self('closed', 'The registrations are closed: an organiser changes the entry.');
    }

    public static function changed(): self
    {
        return new self('changed', 'Somebody changed it since the page was opened.');
    }

    public static function minor(): self
    {
        return new self('minor', 'Only an organiser says that an entry has no minor any more.');
    }

    public static function noOrder(): self
    {
        return new self('no_order', 'The contest has no running order yet.');
    }

    public static function noJudging(): self
    {
        return new self('judging', 'The judges score between the opening and the closing of the judging.');
    }

    public static function judge(): self
    {
        return new self('judge', 'The directory does not offer this member as a judge.');
    }

    public static function judged(): self
    {
        return new self('judged', 'An entry a judge scored cannot be recused by them.');
    }

    public static function noVote(): self
    {
        return new self('vote_closed', 'The public vote is not open.');
    }

    public static function badge(): self
    {
        return new self('badge', 'No badge has this code.');
    }

    public static function voted(): self
    {
        return new self('voted', 'This badge already voted.');
    }

    public static function tooEarly(): self
    {
        return new self('early', 'The awards are announced once the judging and the public vote are over.');
    }

    public static function noAward(): self
    {
        return new self('no_award', 'No entry has enough scores nor votes for an award.');
    }
}
