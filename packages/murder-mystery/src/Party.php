<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;

/**
 * One evening of a mystery: its host, who plays the role of each guest, the round reached, the clues the host handed
 * out, and the accusation of each guest. The host runs the evening and plays no role: they know the solution.
 */
final readonly class Party
{
    /**
     * @param array<string, string> $cast        the character each guest plays, by guest
     * @param int                   $round       the round reached: 0 before the first, the last one from the accusations
     * @param list<string>          $handedOut   the clues the host handed out, in the order given
     * @param array<string, string> $accusations the guess of each guest who accused, by guest, as Accusation::guess()
     *                                           writes it
     * @param int                   $revision    how many times the store has saved it: 0 for a party not kept yet
     *
     * @throws InvalidMystery when a value is out of its shape, a character is played twice, the host plays a role, or
     *                        someone accuses without a role
     */
    public function __construct(
        public string $id,
        public string $mystery,
        public string $host,
        public array $cast = [],
        public PartyStage $stage = PartyStage::Casting,
        public int $round = 0,
        public array $handedOut = [],
        public array $accusations = [],
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a party');
        Guard::identifier($mystery, 'a mystery');
        Guard::identifier($host, 'a host');
        Guard::range(\count($cast), 0, Mystery::MAX_CHARACTERS, 'The guests of a party');

        foreach ($cast as $guest => $character) {
            Guard::identifier($guest, 'a guest');
            Guard::identifier($character, 'a character');
        }

        Guard::unique($cast, 'The roles of a party');

        if (\array_key_exists($host, $cast)) {
            throw InvalidMystery::because('The host of a party plays no role.');
        }

        Guard::range($round, 0, Mystery::MAX_ROUNDS, 'The round of a party');
        Guard::range(\count($handedOut), 0, Mystery::MAX_CLUES, 'The clues handed out');

        foreach ($handedOut as $clue) {
            Guard::identifier($clue, 'a clue');
        }

        Guard::unique($handedOut, 'The clues handed out');

        foreach ($accusations as $guest => $guess) {
            if (!\array_key_exists($guest, $cast)) {
                throw InvalidMystery::because(\sprintf('Only a guest with a role accuses, not "%s".', $guest));
            }

            Accusation::fromGuess($guess);
        }

        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a party');
    }

    /** The party kept once more, one revision on. */
    public function saved(): self
    {
        return $this->with(revision: $this->revision + 1);
    }

    /**
     * @param array<string, string> $cast
     */
    public function withCast(array $cast): self
    {
        return $this->with(cast: $cast);
    }

    /** The newcomer in the place and the role of a guest who left, whose accusation goes with them. */
    public function withReplacement(string $guest, string $newcomer): self
    {
        $cast = [];

        foreach ($this->cast as $player => $character) {
            $cast[$player === $guest ? $newcomer : $player] = $character;
        }

        $accusations = $this->accusations;
        unset($accusations[$guest]);

        return $this->with(cast: $cast, accusations: $accusations);
    }

    public function at(PartyStage $stage, int $round): self
    {
        return $this->with(stage: $stage, round: $round);
    }

    public function withHandedOut(string $clue): self
    {
        return $this->with(handedOut: [...$this->handedOut, $clue]);
    }

    public function withAccusation(string $guest, Accusation $accusation): self
    {
        return $this->with(accusations: [...$this->accusations, $guest => $accusation->guess()]);
    }

    public function isGuest(string $member): bool
    {
        return \array_key_exists($member, $this->cast);
    }

    /** Whether the member hosts the party or plays a role in it. */
    public function isSeenBy(string $member): bool
    {
        return $member === $this->host || $this->isGuest($member);
    }

    /**
     * @param array<string, string>|null $cast
     * @param list<string>|null          $handedOut
     * @param array<string, string>|null $accusations
     */
    private function with(?array $cast = null, ?PartyStage $stage = null, ?int $round = null, ?array $handedOut = null, ?array $accusations = null, ?int $revision = null): self
    {
        return new self($this->id, $this->mystery, $this->host, $cast ?? $this->cast, $stage ?? $this->stage, $round ?? $this->round, $handedOut ?? $this->handedOut, $accusations ?? $this->accusations, $revision ?? $this->revision);
    }
}
