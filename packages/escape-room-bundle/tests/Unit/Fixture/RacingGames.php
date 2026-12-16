<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\EscapeRoomBundle\Application\Contract\GameRecord;
use Tilttek\EscapeRoomBundle\Application\Contract\GameStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Memory\InMemoryGameStore;

/**
 * Games in memory where another move lands between the reading of a game and its next write: `$meanwhile` runs once,
 * just before that write.
 */
final class RacingGames implements GameStore
{
    /** @var ?Closure(): mixed */
    public ?Closure $meanwhile = null;

    public function __construct(
        private readonly InMemoryGameStore $games = new InMemoryGameStore(),
    ) {
    }

    #[Override]
    public function create(string $id, array $values, ?DateTimeImmutable $deadline): bool
    {
        return $this->games->create($id, $values, $deadline);
    }

    #[Override]
    public function update(string $id, int $revision, array $values, ?DateTimeImmutable $deadline): bool
    {
        $meanwhile = $this->meanwhile;
        $this->meanwhile = null;

        if ($meanwhile instanceof Closure) {
            $meanwhile();
        }

        return $this->games->update($id, $revision, $values, $deadline);
    }

    #[Override]
    public function claimExpiry(string $id): bool
    {
        return $this->games->claimExpiry($id);
    }

    #[Override]
    public function find(string $id): ?GameRecord
    {
        return $this->games->find($id);
    }

    #[Override]
    public function due(DateTimeImmutable $at, int $limit): array
    {
        return $this->games->due($at, $limit);
    }

    #[Override]
    public function ofTeam(ResourceReference $team): array
    {
        return $this->games->ofTeam($team);
    }

    #[Override]
    public function eraseTeam(ResourceReference $team, ResourceReference $pseudonym): int
    {
        return $this->games->eraseTeam($team, $pseudonym);
    }

    #[Override]
    public function forget(string ...$ids): int
    {
        return $this->games->forget(...$ids);
    }
}
