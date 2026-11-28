<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Schema\Schema;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Exchange\Exception\ExchangeRefused;
use Tilttek\Exchange\ExchangeKey;
use Tilttek\Exchange\Trade\Offer;
use Tilttek\Exchange\Trade\OfferStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalOfferStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeTables;

#[CoversClass(DbalOfferStore::class)]
final class DbalOfferStoreTest extends OfferStoreTestCase
{
    #[Override]
    protected function store(): OfferStore
    {
        return new DbalOfferStore(Database::connection());
    }

    public function testTheItemsKeepTheirOrderOnEachSide(): void
    {
        $store = new DbalOfferStore(Database::connection());
        $store->open(self::offer('a', 1, 2, ['card:9', 'card:1', 'card:5'], ['card:8', 'card:2']));

        self::assertSame(['card:9', 'card:1', 'card:5'], $store->find(ExchangeKey::fromString('a'))?->toArray()['offered']);
        self::assertSame(['card:8', 'card:2'], $store->find(ExchangeKey::fromString('a'))->toArray()['requested']);

        $store->open(self::offer('b', 1, 2, [], ['card:7']));
        $onlyRequested = $store->find(ExchangeKey::fromString('b'));
        self::assertInstanceOf(Offer::class, $onlyRequested);
        self::assertSame([[], ['card:7']], [$onlyRequested->offered, $onlyRequested->toArray()['requested']]);
    }

    public function testTheProposerIsLockedByARowNamedFromAHashOfTheirReference(): void
    {
        $connection = Database::connection();
        $store = new DbalOfferStore($connection);

        $connection->transactional(static function () use ($store): void {
            $store->lockProposer(ResourceReference::of('member', '1'));
            $store->lockProposer(ResourceReference::of('member', '1'));
            $store->lockProposer(ResourceReference::of('member', '2'));
        });

        self::assertSame(hash('sha256', 'member:1'), DbalOfferStore::proposerHash(ResourceReference::of('member', '1')));
        self::assertEquals(
            [['proposer_hash' => hash('sha256', 'member:1'), 'offers' => 2], ['proposer_hash' => hash('sha256', 'member:2'), 'offers' => 1]],
            $connection->fetchAllAssociative('SELECT proposer_hash, offers FROM '.ExchangeTables::PROPOSER_LOCKS.' ORDER BY offers DESC'),
        );
    }

    public function testTheProposerIsLockedOnlyInsideATransaction(): void
    {
        $connection = Database::connection();

        try {
            new DbalOfferStore($connection)->lockProposer(ResourceReference::of('member', '1'));
            self::fail('A refusal was expected.');
        } catch (LogicException $logicException) {
            self::assertSame('The offers of a proposer are locked inside a transaction of the connection: run Trades with DbalTransaction.', $logicException->getMessage());
        }

        self::assertSame([], $connection->fetchFirstColumn('SELECT proposer_hash FROM '.ExchangeTables::PROPOSER_LOCKS));
    }

    public function testAProposerLockedByOneConnectionIsNotLockedByAnotherUntilItsTransactionEnds(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'tilttek-exchange-');
        self::assertIsString($file);

        try {
            $first = $this->file($file, true);
            $second = $this->file($file, false);
            $member = ResourceReference::of('member', '1');
            $first->beginTransaction();
            new DbalOfferStore($first)->lockProposer($member);
            $second->beginTransaction();

            try {
                new DbalOfferStore($second)->lockProposer($member);
                self::fail('The second connection should have waited.');
            } catch (DriverException $exception) {
                self::assertStringContainsString('locked', $exception->getMessage());
            }

            $second->rollBack();
            $first->commit();
            $second->transactional(static function () use ($second, $member): void {
                new DbalOfferStore($second)->lockProposer($member);
            });

            self::assertEquals(2, $second->fetchOne('SELECT offers FROM '.ExchangeTables::PROPOSER_LOCKS));
        } finally {
            unlink($file);
        }
    }

    public function testTheLockRowOfAMemberIsErasedWithThem(): void
    {
        $connection = Database::connection();
        $store = new DbalOfferStore($connection);
        $connection->transactional(static function () use ($store): void {
            $store->lockProposer(ResourceReference::of('member', '1'));
            $store->lockProposer(ResourceReference::of('member', '2'));
        });

        $store->eraseMember(ResourceReference::of('member', '1'));

        self::assertSame([hash('sha256', 'member:2')], $connection->fetchFirstColumn('SELECT proposer_hash FROM '.ExchangeTables::PROPOSER_LOCKS));
    }

    public function testARefusedOfferWritesNothing(): void
    {
        $connection = Database::connection();
        $store = new DbalOfferStore($connection);
        $store->open(self::offer('a', 1, 2, ['card:2'], []));

        try {
            $store->open(self::offer('b', 1, 3, ['card:1', 'card:2'], ['card:3']));
            self::fail('A refusal was expected.');
        } catch (ExchangeRefused) {
            self::assertNull($store->find(ExchangeKey::fromString('b')));
            self::assertSame(['card:2'], $connection->fetchFirstColumn('SELECT item FROM '.ExchangeTables::HOLDS));
            self::assertSame(['a'], $connection->fetchFirstColumn('SELECT DISTINCT offer_key FROM '.ExchangeTables::OFFER_ITEMS));
        }
    }

    /**
     * A connection to a SQLite file that does not wait for a lock another connection holds.
     */
    private function file(string $path, bool $create): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $path]);
        $connection->executeStatement('PRAGMA busy_timeout = 0');

        if ($create) {
            foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(ExchangeTables::configure(Schema::editor()->create())->getTables()) as $sql) {
                $connection->executeStatement($sql);
            }
        }

        return $connection;
    }
}
