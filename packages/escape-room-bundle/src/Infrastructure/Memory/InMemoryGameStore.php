<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Memory;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Symfony\Contracts\Service\ResetInterface;
use Tilttek\EscapeRoomBundle\Application\Contract\GameRecord;
use Tilttek\EscapeRoomBundle\Application\Contract\GameStore;

/**
 * The games in the memory of the process, for tests; `reset()`, tagged `kernel.reset`, forgets them between two
 * requests of a worker.
 */
final class InMemoryGameStore implements GameStore, ResetInterface
{
    /** @var array<string, array{values: array<array-key, mixed>, deadline: ?DateTimeImmutable, revision: int}> */
    private array $games = [];

    #[Override]
    public function create(string $id, array $values, ?DateTimeImmutable $deadline): bool
    {
        if (isset($this->games[$id])) {
            return false;
        }

        $this->games[$id] = ['values' => $values, 'deadline' => $deadline, 'revision' => 0];

        return true;
    }

    #[Override]
    public function update(string $id, int $revision, array $values, ?DateTimeImmutable $deadline): bool
    {
        if (($this->games[$id]['revision'] ?? null) !== $revision) {
            return false;
        }

        $this->games[$id] = ['values' => $values, 'deadline' => $deadline, 'revision' => $revision + 1];

        return true;
    }

    #[Override]
    public function claimExpiry(string $id): bool
    {
        if (!($this->games[$id]['deadline'] ?? null) instanceof DateTimeImmutable) {
            return false;
        }

        $this->games[$id]['deadline'] = null;

        return true;
    }

    #[Override]
    public function find(string $id): ?GameRecord
    {
        $game = $this->games[$id] ?? null;

        return null === $game ? null : new GameRecord($game['values'], $game['revision'], $game['deadline']);
    }

    #[Override]
    public function due(DateTimeImmutable $at, int $limit): array
    {
        $due = [];

        foreach ($this->games as $id => $game) {
            if ($game['deadline'] instanceof DateTimeImmutable && $game['deadline']->getTimestamp() <= $at->getTimestamp()) {
                $due[$id] = $game['deadline']->format('Uu');
            }
        }

        asort($due);

        return \array_slice(array_map(strval(...), array_keys($due)), 0, max(1, $limit));
    }

    #[Override]
    public function ofTeam(ResourceReference $team): array
    {
        $games = [];

        foreach ($this->games as $id => $game) {
            if (($game['values']['team'] ?? null) === $team->toString()) {
                $games[$id] = $game['values'];
            }
        }

        return $games;
    }

    #[Override]
    public function eraseTeam(ResourceReference $team, ResourceReference $pseudonym): int
    {
        $erased = 0;

        foreach ($this->games as $id => $game) {
            if (($game['values']['team'] ?? null) === $team->toString()) {
                $this->games[$id] = [
                    'values' => [...$game['values'], 'team' => $pseudonym->toString(), 'public' => false],
                    'deadline' => $game['deadline'],
                    'revision' => $game['revision'] + 1,
                ];
                ++$erased;
            }
        }

        return $erased;
    }

    #[Override]
    public function forget(string ...$ids): int
    {
        $known = array_intersect_key($this->games, array_flip($ids));
        $this->games = array_diff_key($this->games, $known);

        return \count($known);
    }

    #[Override]
    public function reset(): void
    {
        $this->games = [];
    }
}
