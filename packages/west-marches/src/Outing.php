<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * An outing on the board: proposed by a player with a goal, taken and scheduled by one game master of the group, joined
 * by whichever characters are free that day. Once its party is full, others wait for a seat.
 */
final readonly class Outing
{
    public const int MAX_TITLE_BYTES = 200;

    public const int MAX_GOAL_BYTES = 2_000;

    public const int MAX_PARTY = 12;

    public const int MAX_WAITING = 50;

    public string $goal;

    /**
     * @param string            $proposedBy  the member who put it on the board
     * @param string            $goal        what the party sets out to do, line feeds allowed; a "\r\n" is kept as "\n"
     * @param int|null          $minLevel    the lowest level advised, null for none; advice only, it refuses no signup
     * @param int|null          $maxLevel    the highest level advised, on the same terms
     * @param string|null       $gameMaster  the game master who took it, null until then
     * @param DateTimeImmutable $scheduledAt when it is played, given with its game master
     * @param list<Signup>      $party       in the order they signed up, one character per player
     * @param list<Signup>      $waiting     who waits for a seat, first come first; none once the outing is closed
     * @param int               $revision    how many times the store has saved it: 0 for an outing not kept yet
     *
     * @throws InvalidWestMarches when a value is out of its shape, or the outing does not hold together
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $proposedBy,
        public string $title,
        public DateTimeImmutable $proposedAt,
        string $goal = '',
        public int $minPlayers = 1,
        public int $maxPlayers = 6,
        public ?int $minLevel = null,
        public ?int $maxLevel = null,
        public OutingStatus $status = OutingStatus::Proposed,
        public ?string $gameMaster = null,
        public ?DateTimeImmutable $scheduledAt = null,
        public array $party = [],
        public array $waiting = [],
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'an outing');
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($proposedBy, 'a member');
        Guard::text($title, self::MAX_TITLE_BYTES, 'The title of an outing');
        $this->goal = Guard::text($goal, self::MAX_GOAL_BYTES, 'The goal of an outing', blank: true, lines: true);
        Guard::range($minPlayers, 1, self::MAX_PARTY, 'The fewest players of an outing');
        Guard::range($maxPlayers, $minPlayers, self::MAX_PARTY, 'The most players of an outing');
        if (null !== $minLevel) {
            Guard::range($minLevel, 1, Character::MAX_LEVEL, 'The lowest level advised for an outing');
        }

        if (null !== $maxLevel) {
            Guard::range($maxLevel, $minLevel ?? 1, Character::MAX_LEVEL, 'The highest level advised for an outing');
        }

        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of an outing');

        if (null !== $gameMaster) {
            Guard::identifier($gameMaster, 'a game master');
        }

        if ((null === $gameMaster) !== (!$scheduledAt instanceof DateTimeImmutable)) {
            throw InvalidWestMarches::because('An outing has its game master and its date together, or neither.');
        }

        if (null === $gameMaster && (OutingStatus::Scheduled === $status || OutingStatus::Played === $status)) {
            throw InvalidWestMarches::because('A scheduled or played outing has its game master.');
        }

        if (\count($party) > $maxPlayers) {
            throw InvalidWestMarches::because(\sprintf('The party of the outing "%s" holds %d players at most.', $id, $maxPlayers));
        }

        if (\count($waiting) > self::MAX_WAITING) {
            throw InvalidWestMarches::because(\sprintf('The waiting list of the outing "%s" holds %d characters at most.', $id, self::MAX_WAITING));
        }

        if ([] !== $waiting && !$status->isOpen()) {
            throw InvalidWestMarches::because('Only an open outing has a waiting list.');
        }

        $signups = [...$party, ...$waiting];
        $characters = array_map(static fn (Signup $signup): string => $signup->character, $signups);
        $players = array_map(static fn (Signup $signup): string => $signup->player, $signups);

        if (array_unique($characters) !== $characters || array_unique($players) !== $players) {
            throw InvalidWestMarches::because('A party and its waiting list hold each character once, and one character per player.');
        }
    }

    /**
     * @return list<string> the characters of the party, in the order they signed up
     */
    public function characters(): array
    {
        return array_map(static fn (Signup $signup): string => $signup->character, $this->party);
    }

    /**
     * @return list<string> the players of the party, in the order they signed up
     */
    public function players(): array
    {
        return array_map(static fn (Signup $signup): string => $signup->player, $this->party);
    }

    /**
     * @return list<string> the characters waiting for a seat, first come first
     */
    public function waitingCharacters(): array
    {
        return array_map(static fn (Signup $signup): string => $signup->character, $this->waiting);
    }

    /**
     * @return list<string> the players waiting for a seat, first come first
     */
    public function waitingPlayers(): array
    {
        return array_map(static fn (Signup $signup): string => $signup->player, $this->waiting);
    }

    /** When it is played, or when it was proposed while no game master has scheduled it. */
    public function date(): DateTimeImmutable
    {
        return $this->scheduledAt ?? $this->proposedAt;
    }

    public function isFull(): bool
    {
        return \count($this->party) >= $this->maxPlayers;
    }

    /** Enough players have signed up for it to be played. */
    public function isReady(): bool
    {
        return \count($this->party) >= $this->minPlayers;
    }

    /** Whether the level is within the levels advised; an outing that advises none suits them all. */
    public function suits(int $level): bool
    {
        return $level >= ($this->minLevel ?? 1) && $level <= ($this->maxLevel ?? Character::MAX_LEVEL);
    }

    public function scheduled(string $gameMaster, DateTimeImmutable $at): self
    {
        return $this->copy(OutingStatus::Scheduled, $gameMaster, $at, $this->party, $this->waiting);
    }

    public function withSignup(Signup $signup): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, [...$this->party, $signup], $this->waiting);
    }

    public function withWaiting(Signup $signup): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, $this->party, [...$this->waiting, $signup]);
    }

    public function withoutWaiting(string $character): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, $this->party, $this->except($this->waiting, $character));
    }

    /** The waiting character moved to the party, with the signup that seats it. */
    public function withAdmitted(Signup $signup): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, [...$this->party, $signup], $this->except($this->waiting, $signup->character));
    }

    public function without(string $character): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, $this->except($this->party, $character), $this->waiting);
    }

    /** The outing with the texts given, whatever its status; the rest is unchanged. */
    public function corrected(?string $title = null, ?string $goal = null): self
    {
        return $this->copy($this->status, $this->gameMaster, $this->scheduledAt, $this->party, $this->waiting, $title, $goal);
    }

    public function played(): self
    {
        return $this->copy(OutingStatus::Played, $this->gameMaster, $this->scheduledAt, $this->party, []);
    }

    public function cancelled(): self
    {
        return $this->copy(OutingStatus::Cancelled, $this->gameMaster, $this->scheduledAt, $this->party, []);
    }

    /**
     * @param list<Signup> $signups
     *
     * @return list<Signup>
     */
    private function except(array $signups, string $character): array
    {
        return array_values(array_filter($signups, static fn (Signup $signup): bool => $signup->character !== $character));
    }

    /**
     * @param list<Signup> $party
     * @param list<Signup> $waiting
     */
    private function copy(OutingStatus $status, ?string $gameMaster, ?DateTimeImmutable $scheduledAt, array $party, array $waiting, ?string $title = null, ?string $goal = null): self
    {
        return new self(
            $this->id,
            $this->campaign,
            $this->proposedBy,
            $title ?? $this->title,
            $this->proposedAt,
            $goal ?? $this->goal,
            $this->minPlayers,
            $this->maxPlayers,
            $this->minLevel,
            $this->maxLevel,
            $status,
            $gameMaster,
            $scheduledAt,
            $party,
            $waiting,
            $this->revision + 1,
        );
    }
}
