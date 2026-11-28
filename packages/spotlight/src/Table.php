<?php

declare(strict_types=1);

namespace Tilttek\Spotlight;

use DateTimeImmutable;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\Internal\Identifier;
use Tilttek\Spotlight\Internal\Millis;

/**
 * The spotlight of a table: who sees the counts, when a player is behind, its players in seat order with their counts,
 * the player holding the scene, the time of that scene counted before it last started running, since when it runs —
 * null while paused or when no one holds the scene — the queue of raised hands in order, whether the table is paused or
 * closed, and its version in the store.
 */
final readonly class Table
{
    /** The most players of a table. */
    public const int MAX_PLAYERS = 20;

    /** @var non-empty-list<PlayerShare> */
    public array $players;

    /** @var list<string> */
    public array $queue;

    /**
     * @param list<PlayerShare> $players      1 to 20, in seat order, each identifier once
     * @param ?string           $holder       the player holding the scene, or null
     * @param int               $sceneElapsed the milliseconds counted in the scene before `runningSince`
     * @param list<string>      $queue        the waiting players, first come first, each once and on the table
     *
     * @throws InvalidSpotlight when an identifier is not one, a player comes twice, the players are too few or too
     *                          many, the holder or a waiting player is not one of them, or a count is below 0
     */
    public function __construct(
        public string $id,
        array $players,
        public Visibility $visibility = Visibility::GameMaster,
        public FairnessPolicy $policy = new FairnessPolicy(),
        public ?string $holder = null,
        public int $sceneElapsed = 0,
        public ?DateTimeImmutable $runningSince = null,
        array $queue = [],
        public bool $paused = false,
        public bool $closed = false,
        public int $version = 0,
    ) {
        Identifier::check($id, 'a table');
        if ([] === $players || \count($players) > self::MAX_PLAYERS) {
            throw InvalidSpotlight::because(\sprintf('A table has 1 to %d players.', self::MAX_PLAYERS));
        }

        $seen = [];
        foreach ($players as $player) {
            if (isset($seen[$player->id])) {
                throw InvalidSpotlight::because(\sprintf('The player %s comes twice at the table.', $player->id));
            }

            $seen[$player->id] = true;
        }

        if (null !== $holder && !isset($seen[$holder])) {
            throw InvalidSpotlight::because(\sprintf('The holder %s is not at the table.', $holder));
        }

        $waiting = [];
        foreach ($queue as $player) {
            if (!isset($seen[$player]) || isset($waiting[$player])) {
                throw InvalidSpotlight::because(\sprintf('The waiting player %s is not at the table, or waits twice.', $player));
            }

            $waiting[$player] = true;
        }

        if ($sceneElapsed < 0 || $version < 0) {
            throw InvalidSpotlight::because('The time of a scene and the version of a table are 0 or more.');
        }

        $this->players = $players;
        $this->queue = $queue;
    }

    /**
     * The player, or null when the table has none of the identifier.
     */
    public function player(string $id): ?PlayerShare
    {
        foreach ($this->players as $player) {
            if ($player->id === $id) {
                return $player;
            }
        }

        return null;
    }

    /**
     * The milliseconds counted in the scene in progress at a moment.
     */
    public function sceneTime(int $now): int
    {
        if (!$this->runningSince instanceof DateTimeImmutable) {
            return $this->sceneElapsed;
        }

        return $this->sceneElapsed + Millis::between($this->runningSince, $now);
    }

    /**
     * The milliseconds a player held the scene at a moment, the scene in progress counted.
     */
    public function held(PlayerShare $player, int $now): int
    {
        return $player->id === $this->holder ? $player->held + $this->sceneTime($now) : $player->held;
    }

    /**
     * The milliseconds every player held the scene at a moment.
     */
    public function total(int $now): int
    {
        return array_sum(array_map(static fn (PlayerShare $player): int => $player->held, $this->players)) + (null === $this->holder ? 0 : $this->sceneTime($now));
    }

    /**
     * @param list<PlayerShare> $players
     * @param list<string>      $queue
     */
    public function with(array $players, ?string $holder, int $sceneElapsed, ?DateTimeImmutable $runningSince, array $queue, bool $paused, bool $closed): self
    {
        return new self($this->id, $players, $this->visibility, $this->policy, $holder, $sceneElapsed, $runningSince, $queue, $paused, $closed, $this->version);
    }

    /**
     * The table with one player changed.
     */
    public function withPlayer(PlayerShare $changed): self
    {
        $players = array_map(static fn (PlayerShare $one): PlayerShare => $one->id === $changed->id ? $changed : $one, $this->players);

        return $this->with($players, $this->holder, $this->sceneElapsed, $this->runningSince, $this->queue, $this->paused, $this->closed);
    }

    public function withVersion(int $version): self
    {
        return new self($this->id, $this->players, $this->visibility, $this->policy, $this->holder, $this->sceneElapsed, $this->runningSince, $this->queue, $this->paused, $this->closed, $version);
    }
}
