<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\MockClock;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\DispatchedEvents;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;

/**
 * The services of the bundle on a connection, with two games in the catalogue.
 */
final readonly class Site
{
    public Catalog $catalog;

    public DbalPlayStore $store;

    public Listener $listener;

    public Access $access;

    public PlayLog $log;

    public PlayReader $reader;

    public function __construct(Connection $connection)
    {
        $this->catalog = new Catalog(new InMemoryCatalogStore(), new MockClock('2027-03-15 17:00:00 UTC'));
        $this->catalog->add('azul', new Details('Azul'));
        $this->catalog->add('chess', new Details('Chess'));

        $this->store = new DbalPlayStore($connection);
        $this->listener = new Listener();
        $this->access = new Access();
        $this->log = new PlayLog($this->store, $this->catalog, new DispatchedEvents($this->listener));
        $this->reader = new PlayReader($this->log, $this->store, $this->access);
    }

    /**
     * A play `ada` logged, with herself, the members given and a guest.
     *
     * @param list<string> $with
     */
    public function play(string $id = 'one', array $with = ['bob'], ?string $group = null, string $by = 'ada', string $game = 'azul', ?string $at = '2027-03-10 20:00:00 UTC'): Play
    {
        return $this->log->record(new Play($id, $game, $by, [new Seat($by, 40, true), ...array_map(static fn (string $member): Seat => new Seat($member, 30), $with), new Seat(null, 20)], Result::Competitive, null === $at ? null : new DateTimeImmutable($at), 45, $group, 'At the club'));
    }
}
