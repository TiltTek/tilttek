<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Memory;

use Override;
use Phil\Resource\ResourceReference;
use Symfony\Contracts\Service\ResetInterface;
use Tilttek\EscapeRoom\RoomResult;
use Tilttek\EscapeRoomBundle\Application\Contract\GameStore;
use Tilttek\EscapeRoomBundle\Application\Contract\ResultStore;

/**
 * The results in the memory of the process, for tests; `reset()`, tagged `kernel.reset`, forgets them between two
 * requests of a worker. A result is written only while the games beside it hold its game at the revision given.
 */
final class InMemoryResultStore implements ResultStore, ResetInterface
{
    /** @var array<string, RoomResult> */
    private array $results = [];

    public function __construct(
        private readonly GameStore $games,
    ) {
    }

    #[Override]
    public function record(string $game, int $revision, RoomResult $result): void
    {
        if ($this->games->find($game)?->revision === $revision) {
            $this->results[$game] = $result;
        }
    }

    #[Override]
    public function shown(string $room, int $limit): array
    {
        $shown = array_filter($this->results, static fn (RoomResult $result): bool => $result->public && $result->room === $room);
        usort($shown, static fn (RoomResult $a, RoomResult $b): int => [$a->finalSeconds, $a->hints, $a->escapedAt->format('Uu')] <=> [$b->finalSeconds, $b->hints, $b->escapedAt->format('Uu')]);

        return \array_slice($shown, 0, max(1, $limit));
    }

    #[Override]
    public function ofTeam(ResourceReference $team): array
    {
        return array_filter($this->results, static fn (RoomResult $result): bool => $result->team->equals($team));
    }

    #[Override]
    public function forgetTeam(ResourceReference $team): int
    {
        $results = $this->ofTeam($team);
        $this->results = array_diff_key($this->results, $results);

        return \count($results);
    }

    #[Override]
    public function reset(): void
    {
        $this->results = [];
    }
}
