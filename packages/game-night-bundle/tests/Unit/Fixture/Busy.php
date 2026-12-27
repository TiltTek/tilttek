<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\GameNight;

/**
 * A store where something happens just before the next writes, one at a time, or before each reading.
 */
final class Busy implements NightStore
{
    /** @var list<Closure(GameNight): void> */
    public array $before = [];

    /** @var ?Closure(): void */
    public ?Closure $reads = null;

    public function __construct(
        private readonly NightStore $store,
    ) {
    }

    #[Override]
    public function night(string $id): GameNight
    {
        if ($this->reads instanceof Closure) {
            ($this->reads)();
        }

        return $this->store->night($id);
    }

    #[Override]
    public function save(GameNight $night): GameNight
    {
        $before = array_shift($this->before);

        if ($before instanceof Closure) {
            $before($night);
        }

        return $this->store->save($night);
    }
}
