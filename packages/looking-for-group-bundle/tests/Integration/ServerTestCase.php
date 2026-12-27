<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Integration;

use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\ColumnEditor;
use Override;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use RuntimeException;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;
use Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure\RecordLedgerTestCase;
use Tilttek\TableSafety\SafetyTool;

/**
 * The ledger's contract, then the whole of the bundle, on a real server.
 */
abstract class ServerTestCase extends RecordLedgerTestCase
{
    private ?Connection $connection = null;

    private string $url = '';

    /**
     * The variables of the server's URL, the package's own first.
     *
     * @return list<string>
     */
    abstract protected static function variables(): array;

    #[Override]
    protected function setUp(): void
    {
        $this->url = ServerDatabase::url(...static::variables()) ?? self::markTestSkipped(\sprintf('Set %s, or run phil-dev services, to test against a real server.', implode(' or ', static::variables())));
        $this->connection = ServerDatabase::connect($this->url);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->connection?->close();
        $this->connection = null;
    }

    public function testAMigrationGeneratedAgainChangesNothing(): void
    {
        $manager = $this->connection()->createSchemaManager();
        $wanted = ServerDatabase::schema($this->connection());

        foreach ([LookingForGroupTables::details(), LookingForGroupTables::messages(), LookingForGroupTables::ledger()] as $name) {
            $difference = $manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $wanted->getTable($name));

            self::assertTrue($difference->isEmpty(), $name);
        }
    }

    public function testTheTemplatesOfTheVersionBeforeAreMigratedWithTheirRowsKept(): void
    {
        $connection = $this->connection();
        $manager = $connection->createSchemaManager();
        $name = LookingForGroupTables::details();
        $wanted = ServerDatabase::schema($connection)->getTable($name);
        $connection->executeStatement('DROP TABLE '.$name);
        $manager->createTable($wanted->edit()->modifyColumnByUnquotedName('template', static function (ColumnEditor $column): void {
            $column->setCharset(null)->setCollation(null);
        })->create());
        $this->site()->publish('T-1', 'gm', new TableDetails(PostKind::Table, ['srd-5.2'], ['fr-CA'], Seats::of(4), template: 'first-steps'));
        $rows = $connection->fetchAllAssociative('SELECT * FROM '.$name);
        self::assertCount(1, $rows);

        $manager->alterTable($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $wanted));

        self::assertTrue($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $wanted)->isEmpty());
        self::assertSame($rows, $connection->fetchAllAssociative('SELECT * FROM '.$name));
        self::assertSame([], $connection->fetchFirstColumn('SELECT listing FROM '.$name.' WHERE template = ?', ['First-Steps']));
        self::assertSame(['T-1'], $connection->fetchFirstColumn('SELECT listing FROM '.$name.' WHERE template = ?', ['first-steps']));
    }

    public function testIdentifiersThatDifferByCaseAreTwo(): void
    {
        $site = $this->site();
        $site->campaign('T-1', 'gm');
        $site->campaign('t-1', 'GM');
        $site->apply('T-1', 'R-1', 'pl', 'Upper');
        $site->apply('T-1', 'r-1', 'PL', 'Lower');

        self::assertSame(['Upper', 'Lower'], [$site->message('R-1'), $site->message('r-1')]);
        self::assertSame(['R-1'], $site->recordedApplicationsOf('pl'));

        $site->records->forgetMember(MemberId::of('gm'));

        self::assertNull($site->details->get(ListingId::of('T-1')));
        self::assertNotNull($site->details->get(ListingId::of('t-1')));
    }

    public function testAPostIsSearchedEditedAndForgotten(): void
    {
        $site = $this->site();
        $week = Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:00')]);
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr-CA'], Seats::of(4), true, [SafetyTool::XCard], $week, GameFormat::Campaign, 'first-steps');
        $site->publish('T-1', 'gm', $details);

        $found = $site->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $week));

        self::assertCount(1, $found);
        self::assertEquals($details, $found->matches[0]->details);
        self::assertSame(240, $found->matches[0]->overlapMinutes);

        $site->apply('T-1', 'R-1', 'pl', 'Élodie — 你好 🎲');

        self::assertSame('Élodie — 你好 🎲', $site->message('R-1'));

        $site->clock->modify('+181 days');

        self::assertSame(1, $site->records->purge()->messages);

        $site->lookingForGroup->forget(ListingId::of('T-1'));

        self::assertNull($site->details->get(ListingId::of('T-1')));
    }

    public function testAWriteThatFailsInATransactionOfTheApplicationLeavesItUsable(): void
    {
        $site = $this->site();
        $site->campaign('C-1');

        $before = $site->rows();
        $site->messages->savesBreak = true;
        $this->connection()->beginTransaction();

        try {
            $site->apply('C-1', 'R-1');
            self::fail('The store of messages was down.');
        } catch (RuntimeException) {
            $site->messages->savesBreak = false;
        }

        self::assertSame($before, $site->rows());

        $site->apply('C-1', 'R-1');

        try {
            $site->apply('C-1', 'R-1', 'other');
            self::fail('The identifier was taken.');
        } catch (InvalidPost) {
            // PostgreSQL refuses every statement after an error, unless a savepoint took it.
            $this->connection()->commit();
        }

        self::assertSame(['R-1'], $site->recordedApplicationsOf('pl'));
        self::assertSame([], $site->recordedApplicationsOf('other'));
    }

    public function testAnotherRequestIsRefusedTheIdentifierAlreadyTaken(): void
    {
        $site = $this->site();
        $site->campaign('C-1');
        $site->apply('C-1', 'R-1', 'one', 'The first.');

        $other = ServerDatabase::open($this->url);

        try {
            Site::onDoctrine($other)->apply('C-1', 'R-1', 'two', 'The second.');
            self::fail('The identifier was taken.');
        } catch (InvalidPost) {
            self::assertSame('The first.', $site->message('R-1'));
        } finally {
            $other->close();
        }

        self::assertSame([], $site->ledger->writtenBy(MemberId::of('two'), RecordKind::Application, 1));
    }

    #[Override]
    protected function ledger(): DbalRecordLedger
    {
        return new DbalRecordLedger($this->connection());
    }

    private function site(): Site
    {
        return Site::onDoctrine($this->connection());
    }

    private function connection(): Connection
    {
        return $this->connection ?? self::fail('The server is connected in setUp().');
    }
}
