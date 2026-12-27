<?php

declare(strict_types=1);

namespace Tilttek\GameEngineBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\GameEngine\GameLog;
use Tilttek\GameEngine\LoggedMove;
use Tilttek\GameEngine\Move;
use Tilttek\GameEngineBundle\Infrastructure\Doctrine\DbalLogStore;

/**
 * An identifier followed by a space, on a database that ignores final spaces: no table is read nor forgotten by it.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testATableIsReadAndForgottenByItsVeryIdentifier(): void
    {
        $store = new DbalLogStore($this->connection);
        $log = new GameLog('table-1', 'roll-race', '1', str_repeat('0123456789abcdef', 4), ['ann', 'bob'], [], [new LoggedMove(1, new Move('roll.wait', 'ann'))]);
        $store->create($log);

        self::assertNull($store->load('table-1 '));
        self::assertNull($store->header('table-1 '));
        self::assertSame([], [...$store->moves('table-1 ', 1, 1)]);
        self::assertFalse($store->delete('table-1 '));

        self::assertEquals($log, $store->load('table-1'));
        self::assertTrue($store->delete('table-1'));
        self::assertNull($store->load('table-1'));
    }
}
