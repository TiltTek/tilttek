<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Memory;

use Override;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;

/**
 * The counts in memory, for the tests and for a demonstration: they last as long as the process.
 */
final class InMemoryTallyStore implements TallyStore
{
    /** @var array<string, Tally> by the columns of the key and the day */
    private array $tallies = [];

    #[Override]
    public function add(TallyKey $key, string $day, int $count): void
    {
        $id = implode("\n", [$key->kind->value, $day, $key->name, $key->part, $key->outcomeColumn()]);
        $this->tallies[$id] = new Tally($key, $day, ($this->tallies[$id]->count ?? 0) + $count);
    }

    #[Override]
    public function between(TallyKind $kind, string $firstDay, string $lastDay): array
    {
        ksort($this->tallies, \SORT_STRING);

        return array_values(array_filter(
            $this->tallies,
            static fn (Tally $tally): bool => $tally->key->kind === $kind && $tally->day >= $firstDay && $tally->day <= $lastDay,
        ));
    }
}
