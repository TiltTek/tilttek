<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use DateTimeImmutable;
use Override;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\Projection;

/**
 * The projection that rolls the loot of the activity on the verbs its rules name; the cancellation of an activity takes
 * its item back if the member still has it and never traded it. Before a rebuild, the drops of the period are
 * forgotten, with the copies they gave that never changed hands, then rolled again — to the same draws — as the
 * activity is replayed.
 */
final readonly class LootProjection implements Projection
{
    public const string NAME = 'collections.loot';

    public function __construct(
        private ActivityLoot $loot,
        private string $name = self::NAME,
    ) {
    }

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function filter(): Filter
    {
        return Filter::all()->verbs(...array_map(static fn (LootRule $rule): string => $rule->verb->value, $this->loot->rules()));
    }

    #[Override]
    public function apply(Entry $entry): void
    {
        if ($entry->isCancellation()) {
            $this->loot->takeBack($entry->activity);

            return;
        }

        $this->loot->roll($entry->activity);
    }

    #[Override]
    public function reset(?DateTimeImmutable $since): void
    {
        $this->loot->forget($since);
    }
}
