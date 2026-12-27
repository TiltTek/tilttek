<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\MockClock;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\DispatchedEvents;
use Tilttek\GameNightBundle\Application\NightForgetter;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\DbalNightStore;

/**
 * The services of the bundle on a connection, with two games in the catalogue, on 15 March 2027.
 */
final readonly class Site
{
    public MockClock $clock;

    public Catalog $catalog;

    public DbalNightStore $rows;

    public Busy $store;

    public Listener $listener;

    public Access $access;

    public GameNights $nights;

    public NightReader $reader;

    public NightForgetter $forgetter;

    public OpenGames $open;

    public function __construct(Connection $connection)
    {
        $this->clock = new MockClock('2027-03-15 17:00:00 UTC');
        $this->catalog = new Catalog(new InMemoryCatalogStore(), $this->clock);
        $this->catalog->add('azul', new Details('Azul'));
        $this->catalog->add('chess', new Details('Chess'));

        $this->rows = new DbalNightStore($connection);
        $this->store = new Busy($this->rows);
        $this->listener = new Listener();
        $this->access = new Access();
        $this->nights = new GameNights($this->store, $this->clock, $this->catalog, new DispatchedEvents($this->listener));
        $this->reader = new NightReader($this->store, $this->rows, $this->access, $this->clock);
        $this->forgetter = new NightForgetter($this->nights, $this->store, $this->rows);
        $this->open = new OpenGames($this->catalog);
    }

    /**
     * A night of three hours that `hal` hosts, published, with one table and the members signed up in their order.
     *
     * @param list<string> $members
     */
    public function night(string $id = 'one', array $members = [], int $seats = 2, string $at = '2027-03-20 19:00:00 UTC', string $host = 'hal'): GameNight
    {
        $startsAt = new DateTimeImmutable($at);
        $this->nights->plan($id, $startsAt, $startsAt->modify('+3 hours'), 'club', $host, [new Table('first', $seats)]);
        $this->nights->publish($id);

        foreach ($members as $member) {
            $this->nights->register($id, $member);
        }

        $this->listener->events = [];

        return $this->nights->get($id);
    }

    /**
     * The members signed up, "+" before those who hold a place.
     *
     * @return list<string>
     */
    public function members(string $id = 'one'): array
    {
        return array_map(static fn (Registration $registration): string => ($registration->isConfirmed() ? '+' : '').$registration->member, $this->nights->get($id)->registrations);
    }
}
