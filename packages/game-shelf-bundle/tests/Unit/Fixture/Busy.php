<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;

/**
 * The store, with what somebody else does just before a shelf is written.
 */
final class Busy implements ShelfRegistry, ShelfStore
{
    /** @var list<Closure(): void> one for each write to come */
    public array $before = [];

    /** @var ?Closure(bool): void told of a choice for the nights, before it is written */
    public ?Closure $choosing = null;

    public function __construct(
        private readonly DbalShelfStore $rows,
    ) {
    }

    #[Override]
    public function shelf(string $member): Shelf
    {
        return $this->rows->shelf($member);
    }

    #[Override]
    public function save(Shelf $shelf): Shelf
    {
        $this->interrupt();

        return $this->rows->save($shelf);
    }

    #[Override]
    public function delete(Shelf $shelf): void
    {
        $this->interrupt();
        $this->rows->delete($shelf);
    }

    #[Override]
    public function showsAtNights(string $member): bool
    {
        return $this->rows->showsAtNights($member);
    }

    #[Override]
    public function showAtNights(string $member, bool $shown): void
    {
        if ($this->choosing instanceof Closure) {
            ($this->choosing)($shown);
        }

        $this->rows->showAtNights($member, $shown);
    }

    #[Override]
    public function bringable(array $members, int $limit): iterable
    {
        return $this->rows->bringable($members, $limit);
    }

    private function interrupt(): void
    {
        $before = array_shift($this->before);

        if ($before instanceof Closure) {
            $before();
        }
    }
}
