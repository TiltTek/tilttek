<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Generator;
use Phil\Poll\Ballot;
use Phil\Poll\Counting\ChoiceCount;
use Phil\Poll\Exception\InvalidPoll;
use Phil\Poll\PollRules;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\VoteRefused;

/**
 * The vote of the public on phil/poll: one choice among the entries on the ballot, one vote a badge — the first vote
 * of a badge counts, the later ones are left out —, and no vote by a contestant for their own entry. Who holds a badge
 * and how a vote reaches the application — a QR code on the badge, a form — belong to the application, which keeps
 * the votes, ideally under a unique key on the badge.
 *
 * A ballot holds 2 to 100 entries. A larger public vote, where no one sees every entry, is better run by pairs with
 * the pairwise voting of phil/proposal-review on the campaign of `Jury`.
 */
final readonly class PublicVote
{
    public const int MAX_ENTRIES = PollRules::MAX_OPTIONS;

    /**
     * @param array<string, Entry> $entries by identifier, in the order of the ballot
     */
    private function __construct(
        public Contest $contest,
        private PollRules $rules,
        private array $entries,
    ) {
    }

    /**
     * The ballot of the registered entries, of one division or of all.
     *
     * @throws InvalidCosplayContest when the ballot would hold fewer than 2 or more than 100 entries
     */
    public static function of(Registrations $registrations, ?string $division = null): self
    {
        return self::ballot($registrations->contest, $registrations->registered($division));
    }

    /**
     * The ballot of the entries that went on stage, in their order.
     *
     * @throws InvalidCosplayContest when the ballot would hold fewer than 2 or more than 100 entries
     */
    public static function onStage(RunningOrder $order): self
    {
        return self::ballot($order->contest, array_map(static fn (Slot $slot): Entry => $slot->entry, $order->slots()));
    }

    /**
     * The identifiers of the entries on the ballot.
     *
     * @return list<string>
     */
    public function entries(): array
    {
        return $this->rules->options;
    }

    /**
     * A vote of a badge for an entry, checked: the entry on the ballot, and the badge's holder, when the application
     * knows them, not one of its contestants.
     *
     * @throws InvalidCosplayContest when the badge or the holder is out of its shape
     * @throws VoteRefused           when the entry is not on the ballot, or the holder is one of its contestants
     */
    public function vote(string $badge, string $entry, ?string $holder = null): Vote
    {
        Text::identifier($badge, 'A badge identifier');

        if (!isset($this->entries[$entry])) {
            throw VoteRefused::because(\sprintf('The public vote of contest "%s" has no entry "%s" on its ballot.', $this->contest->id, Text::shown($entry)));
        }

        if (null !== $holder && $this->entries[$entry]->hasContestant(Text::identifier($holder, 'A badge holder identifier'))) {
            throw VoteRefused::because(\sprintf('Contestant "%s" may not vote for their own entry "%s".', $holder, $entry));
        }

        return new Vote($badge, $entry);
    }

    /**
     * Counts the votes, read once: the first vote of each badge for an entry on the ballot, ties sharing their place.
     *
     * @param iterable<Vote> $votes
     */
    public function count(iterable $votes): PublicVoteResult
    {
        $repeated = 0;
        $offBallot = 0;
        $ballots = (function () use ($votes, &$repeated, &$offBallot): Generator {
            $seen = [];

            foreach ($votes as $vote) {
                if (isset($seen[$vote->badge])) {
                    ++$repeated;

                    continue;
                }

                $seen[$vote->badge] = $vote->badge;

                if (!isset($this->entries[$vote->entry])) {
                    ++$offBallot;

                    continue;
                }

                yield Ballot::of([$vote->entry]);
            }
        })();

        $result = new ChoiceCount()->count($this->rules, $ballots);

        return new PublicVoteResult($result, $repeated, $offBallot);
    }

    /**
     * @param list<Entry> $entries
     *
     * @throws InvalidCosplayContest
     */
    private static function ballot(Contest $contest, array $entries): self
    {
        if (\count($entries) > self::MAX_ENTRIES) {
            throw InvalidCosplayContest::because(\sprintf('A public vote of contest "%s" holds %d entries at most, not %d; run a larger one by pairs.', $contest->id, self::MAX_ENTRIES, \count($entries)));
        }

        $byId = [];

        foreach ($entries as $entry) {
            $byId[$entry->id] = $entry;
        }

        try {
            $rules = PollRules::single(array_map(static fn (Entry $entry): string => $entry->id, $entries));
        } catch (InvalidPoll $invalidPoll) {
            throw InvalidCosplayContest::from($invalidPoll);
        }

        return new self($contest, $rules, $byId);
    }
}
