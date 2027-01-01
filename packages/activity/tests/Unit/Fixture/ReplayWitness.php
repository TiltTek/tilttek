<?php

declare(strict_types=1);

namespace Tilttek\Activity\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use RuntimeException;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\ReplayedProjection;

/**
 * A projection that writes down, in order, what the projector asks of it.
 */
final class ReplayWitness implements ReplayedProjection
{
    /**
     * @var list<int|string>
     */
    public array $seen = [];

    /**
     * @var list<?DateTimeImmutable>
     */
    public array $starts = [];

    public bool $fails = false;

    /**
     * @param (Closure(Entry): void)|null $during what happens elsewhere while an entry is applied
     */
    public function __construct(
        public ?Closure $during = null,
    ) {
    }

    #[Override]
    public function name(): string
    {
        return 'witness';
    }

    #[Override]
    public function filter(): Filter
    {
        return Filter::all();
    }

    #[Override]
    public function apply(Entry $entry): void
    {
        $this->seen[] = $entry->position;
        $during = $this->during;
        $this->during = null;

        if ($during instanceof Closure) {
            $during($entry);
        }
    }

    #[Override]
    public function reset(?DateTimeImmutable $since): void
    {
        $this->seen[] = 'reset';
        $this->starts[] = $since;
    }

    #[Override]
    public function replayed(): void
    {
        $this->seen[] = 'replayed';

        if ($this->fails) {
            throw new RuntimeException('The end of the replay failed.');
        }
    }
}
