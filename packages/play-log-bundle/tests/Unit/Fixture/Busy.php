<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLog\Contract\PlayStore;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;

/**
 * A store where somebody else changes the play just before the next writes.
 */
final class Busy implements PlayStore
{
    public int $conflicts = 0;

    /** How many more once a list was read after a play went. */
    public int $again = 0;

    private bool $written = false;

    /** @var list<int> the limits of the lists asked for */
    public array $limits = [];

    public function __construct(
        private readonly PlayStore $store,
    ) {
    }

    #[Override]
    public function play(string $id): ?Play
    {
        return $this->store->play($id);
    }

    #[Override]
    public function save(Play $play): Play
    {
        $this->interfere($play);

        return $this->store->save($play);
    }

    #[Override]
    public function delete(Play $play): void
    {
        $this->interfere($play);
        $this->store->delete($play);
    }

    #[Override]
    public function plays(PlayQuery $query, int $limit): iterable
    {
        $this->limits[] = $limit;

        if ($this->written && $this->again > 0) {
            [$this->conflicts, $this->again] = [$this->again, 0];
        }

        return $this->store->plays($query, $limit);
    }

    /**
     * The conflicts nothing has met yet.
     */
    public function left(): int
    {
        return $this->conflicts + $this->again;
    }

    private function interfere(Play $play): void
    {
        if ($this->conflicts > 0) {
            --$this->conflicts;

            throw PlayConflict::changed($play->id);
        }

        $this->written = true;
    }
}
