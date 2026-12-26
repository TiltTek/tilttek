<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Psr\Clock\ClockInterface;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Exception\GameNightException;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;

/**
 * Changes the games put to the vote. The library takes the whole list and reads the night again to write it: a game that
 * another host adds between the two would be lost without a word. Here the list is kept only for the night it was made
 * from.
 *
 * @internal
 */
final readonly class Candidates
{
    public function __construct(
        private NightStore $store,
        private ClockInterface $clock,
        private Catalog $catalog,
    ) {
    }

    /**
     * @param GameNight    $read  the night as it was when the list was made
     * @param list<string> $games
     *
     * @throws NightConflict                    when the night changed since
     * @throws EntryNotFound|GameNightException when the library refuses the list
     */
    public function change(GameNight $read, array $games): GameNight
    {
        $asRead = new readonly class($this->store, $read) implements NightStore {
            public function __construct(
                private NightStore $store,
                private GameNight $read,
            ) {
            }

            #[Override]
            public function night(string $id): GameNight
            {
                return $this->read;
            }

            #[Override]
            public function save(GameNight $night): GameNight
            {
                return $this->store->save($night);
            }
        };

        return new GameNights($asRead, $this->clock, $this->catalog)->propose($read->id, $games);
    }
}
