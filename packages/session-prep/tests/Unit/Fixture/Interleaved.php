<?php

declare(strict_types=1);

namespace Tilttek\SessionPrep\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\SessionPrep\Contract\PreparationStore;
use Tilttek\SessionPrep\Preparation;
use Tilttek\SessionPrep\PreparationQuery;

/**
 * A store that runs another request once, right after the next read: what a shared store sees when two requests
 * change the same preparation at once.
 */
final class Interleaved implements PreparationStore
{
    private ?Closure $between = null;

    public function __construct(private readonly PreparationStore $store)
    {
    }

    public function afterNextRead(Closure $between): void
    {
        $this->between = $between;
    }

    #[Override]
    public function preparation(string $id): ?Preparation
    {
        $read = $this->store->preparation($id);
        [$between, $this->between] = [$this->between, null];

        if ($between instanceof Closure) {
            $between();
        }

        return $read;
    }

    #[Override]
    public function save(Preparation $preparation): Preparation
    {
        return $this->store->save($preparation);
    }

    #[Override]
    public function delete(Preparation $preparation): void
    {
        $this->store->delete($preparation);
    }

    #[Override]
    public function preparations(PreparationQuery $query, int $limit): iterable
    {
        return $this->store->preparations($query, $limit);
    }
}
