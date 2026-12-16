<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Domain\Contract;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * The log of the towers: where each roll fell, in order, and the cursor of each table. Every read comes from the
 * store, so that a process serving one request after another keeps nothing between them.
 */
interface TowerDropRepository
{
    /**
     * Keeps a drop and gives it the next position of its table's cursor, after every drop of that table kept before
     * it; two processes dropping at once never share one.
     */
    public function append(ResourceReference $table, string $roll, ?ResourceReference $roller, DateTimeImmutable $at): TowerDrop;

    /**
     * The drops of a table after a position, the earliest first.
     *
     * @return list<TowerDrop>
     */
    public function after(ResourceReference $table, int $position, int $limit): array;

    /**
     * The last drops of a table, the earliest first.
     *
     * @return list<TowerDrop>
     */
    public function latest(ResourceReference $table, int $limit): array;

    public function at(ResourceReference $table, int $position): ?TowerDrop;

    /**
     * Erases every drop of a roller, when the person is erased.
     *
     * @return int how many drops were erased
     */
    public function eraseRoller(ResourceReference $roller): int;

    /**
     * The generation of the table's topic: 0 until it is first renewed.
     */
    public function generation(ResourceReference $table): int;

    /**
     * Moves the table's topic to its next generation.
     *
     * @return int the new generation
     */
    public function renew(ResourceReference $table): int;
}
