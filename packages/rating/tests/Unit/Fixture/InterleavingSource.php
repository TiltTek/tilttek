<?php

declare(strict_types=1);

namespace Tilttek\Rating\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\Rating\Contract\PlaySource;
use Tilttek\Rating\GameResult;

/**
 * A source of results of tests that acts after its first result, as another request does while a long replay runs.
 */
final readonly class InterleavingSource implements PlaySource
{
    /**
     * @param list<GameResult> $results
     * @param Closure(): mixed $meanwhile
     */
    public function __construct(private array $results, private Closure $meanwhile)
    {
    }

    #[Override]
    public function results(string $game): iterable
    {
        foreach ($this->results as $index => $result) {
            yield $result;

            if (0 === $index) {
                ($this->meanwhile)();
            }
        }
    }
}
