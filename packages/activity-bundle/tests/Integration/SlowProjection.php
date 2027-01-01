<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Integration;

use DateTimeImmutable;
use LogicException;
use Override;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\Projection;

/**
 * A projection that writes each position it applies in a file, slowly enough for another process to read the same
 * checkpoint meanwhile.
 */
final readonly class SlowProjection implements Projection
{
    public function __construct(
        private string $file,
    ) {
    }

    #[Override]
    public function name(): string
    {
        return 'slow';
    }

    #[Override]
    public function filter(): Filter
    {
        return Filter::all();
    }

    #[Override]
    public function apply(Entry $entry): void
    {
        usleep(20_000);
        file_put_contents($this->file, $entry->position."\n", \FILE_APPEND | \LOCK_EX);
    }

    #[Override]
    public function reset(?DateTimeImmutable $since): void
    {
        throw new LogicException('The race rebuilds nothing.');
    }
}
