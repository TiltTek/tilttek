<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * A log that keeps the limit of each read of a list, and refuses the reads of a loop that would never end.
 */
final class CountedReads implements TowerDropRepository
{
    private const int MOST = 20;

    /** @var list<int> */
    public array $limits = [];

    public function __construct(
        private readonly TowerDropRepository $drops,
    ) {
    }

    #[Override]
    public function append(ResourceReference $table, string $roll, ?ResourceReference $roller, DateTimeImmutable $at): TowerDrop
    {
        return $this->drops->append($table, $roll, $roller, $at);
    }

    #[Override]
    public function after(ResourceReference $table, int $position, int $limit): array
    {
        $this->count($limit);

        return $this->drops->after($table, $position, $limit);
    }

    #[Override]
    public function latest(ResourceReference $table, int $limit): array
    {
        $this->count($limit);

        return $this->drops->latest($table, $limit);
    }

    #[Override]
    public function at(ResourceReference $table, int $position): ?TowerDrop
    {
        return $this->drops->at($table, $position);
    }

    #[Override]
    public function eraseRoller(ResourceReference $roller): int
    {
        return $this->drops->eraseRoller($roller);
    }

    #[Override]
    public function generation(ResourceReference $table): int
    {
        return $this->drops->generation($table);
    }

    #[Override]
    public function renew(ResourceReference $table): int
    {
        return $this->drops->renew($table);
    }

    private function count(int $limit): void
    {
        $this->limits[] = $limit;

        if (\count($this->limits) > self::MOST) {
            throw new LogicException('The log is read without end.');
        }
    }
}
