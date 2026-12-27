<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\MockClock;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelfBundle\Application\DispatchedEvents;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;

/**
 * The services of the bundle on a connection, with three games in the catalogue, the last one hidden.
 */
final readonly class Site
{
    public InMemoryCatalogStore $games;

    public Catalog $catalog;

    public DbalShelfStore $rows;

    public Busy $store;

    public Listener $listener;

    public GameShelves $shelves;

    public ShelfForgetter $forgetter;

    public OpenGames $open;

    public function __construct(Connection $connection)
    {
        $this->games = new InMemoryCatalogStore();
        $this->catalog = new Catalog($this->games, new MockClock('2027-03-15 17:00:00 UTC'));
        $this->catalog->add('azul', new Details('Azul'), identifiers: [new ExternalId(IdentifierScheme::BoardGameGeek, '230802')]);
        $this->catalog->add('chess', new Details('Chess'), identifiers: [new ExternalId(IdentifierScheme::BoardGameGeek, '171')]);
        $this->catalog->add('old', new Details('Old game'));
        $this->catalog->hide('old');

        $this->rows = new DbalShelfStore($connection);
        $this->store = new Busy($this->rows);
        $this->listener = new Listener();
        $observer = new DispatchedEvents($this->listener);
        $this->shelves = new GameShelves($this->store, $this->catalog, $observer);
        $this->forgetter = new ShelfForgetter($this->store, $this->store, $observer);
        $this->open = new OpenGames($this->catalog);
    }
}
