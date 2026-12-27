<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application\Contract;

use Phil\ProposalReview\Exception\ProposalReviewException;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Vote;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * Where the contests are kept, with their entries, their judges and the votes of the public.
 */
interface ShowStore
{
    /**
     * @throws ContestNotFound
     */
    public function get(string $contest): Show;

    /**
     * @throws ContestRefused when the identifier is taken
     */
    public function create(Show $show): void;

    /**
     * Changes a contest alone: the work is given the contest as it is once every other change is done, and nothing is
     * kept when it throws.
     *
     * @param callable(Show): Show $work
     *
     * @throws ContestNotFound
     * @throws ContestRefused|CosplayContestExceptionInterface|ProposalReviewException when the work does
     */
    public function change(string $contest, callable $work): Show;

    /**
     * Deletes a contest and everything kept of it, and gives it as it was once every other change was done.
     *
     * @throws ContestNotFound
     */
    public function delete(string $contest): Show;

    /**
     * The names of the published contests, or of the others, by identifier, the latest first.
     *
     * @param int<0, max>  $offset
     * @param positive-int $limit
     *
     * @return array<array-key, string>
     */
    public function names(bool $published, int $offset, int $limit): array;

    public function count(bool $published): int;

    /**
     * The contests that keep something of a person: an entry, a place in the jury, a score.
     *
     * @return list<string>
     */
    public function of(string $person): array;

    /**
     * Keeps the vote of a badge, its identifier already hashed.
     *
     * @throws ContestRefused when the badge already voted
     */
    public function vote(string $contest, Vote $vote): void;

    /**
     * @return iterable<Vote>
     */
    public function votes(string $contest): iterable;
}
