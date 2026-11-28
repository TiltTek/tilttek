<?php

declare(strict_types=1);

namespace Tilttek\Exchange\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\Exchange\Transaction;

/**
 * A transaction that runs the steps as they come, counts its runs, and looks at the state at the end of each run,
 * before it would commit.
 */
final class WatchedTransaction implements Transaction
{
    public int $runs = 0;

    /**
     * @var list<mixed>
     */
    public array $seen = [];

    /**
     * @param Closure(): mixed $look what is read at the end of a run
     */
    public function __construct(
        private readonly Closure $look,
    ) {
    }

    #[Override]
    public function run(callable $steps): mixed
    {
        $result = $steps();
        ++$this->runs;
        $this->seen[] = ($this->look)();

        return $result;
    }
}
