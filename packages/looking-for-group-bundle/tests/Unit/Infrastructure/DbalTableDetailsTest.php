<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use DateTimeZone;
use Override;
use Phil\Listings\ListingId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\InsertCountingConnection;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(DbalTableDetails::class)]
#[UsesClass(LookingForGroupTables::class)]
#[UsesClass(StoredRows::class)]
#[UsesClass(StoredRowUnreadable::class)]
final class DbalTableDetailsTest extends TestCase
{
    private const string TABLE = 'tilttek_lfg_details';

    private InsertCountingConnection $connection;

    private DbalTableDetails $store;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = LookingForGroupDatabase::connect();
        $this->store = new DbalTableDetails($this->connection);
    }

    public function testEveryValueOfThePostIsReadBack(): void
    {
        $evening = Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:30'), WeeklySlot::on(7, '00:05', '24:00'), WeeklySlot::on(1, '23:00', '23:59')]);
        $details = new TableDetails(PostKind::Table, ['fate-core', 'srd-5.2'], ['fr-ca', 'en'], Seats::of(5), true, [SafetyTool::XCard, SafetyTool::LinesAndVeils], $evening, GameFormat::Campaign, 'aspects-weekly');

        $this->store->save(ListingId::of('T-1'), $details);

        self::assertEquals($details, $this->store->get(ListingId::of('T-1')));
        self::assertSame(
            ['listing' => 'T-1', 'kind' => 'table', 'systems' => '["fate-core","srd-5.2"]', 'safety_tools' => '["x-card","lines-and-veils"]', 'time_zone' => 'America/Toronto', 'slots' => '[[4,"19:00","23:30"],[7,"00:05","24:00"],[1,"23:00","23:59"]]', 'format' => 'campaign', 'template' => 'aspects-weekly'],
            $this->connection->fetchAssociative('SELECT listing, kind, systems, safety_tools, time_zone, slots, format, template FROM '.self::TABLE),
        );
    }

    public function testAPostWithoutOptionalValuesIsReadBackWithout(): void
    {
        $details = new TableDetails(PostKind::Players, ['srd-5.2'], ['en'], Seats::of(1));

        $this->store->save(ListingId::of('P-1'), $details);

        self::assertEquals($details, $this->store->get(ListingId::of('P-1')));
        self::assertSame(
            ['beginners' => 0, 'safety_tools' => '[]', 'time_zone' => null, 'slots' => null, 'format' => null, 'template' => null],
            $this->connection->fetchAssociative('SELECT beginners, safety_tools, time_zone, slots, format, template FROM '.self::TABLE),
        );
        self::assertNull($this->store->get(ListingId::of('P-2')));
    }

    public function testASecondSaveReplacesTheDetails(): void
    {
        $this->store->save(ListingId::of('T-1'), new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(4), true));
        $edited = new TableDetails(PostKind::Table, ['srd-5.2'], ['en'], Seats::of(3), false, format: GameFormat::OneShot);

        $this->store->save(ListingId::of('T-1'), $edited);

        self::assertSame(1, $this->connection->inserts);
        self::assertEquals($edited, $this->store->get(ListingId::of('T-1')));
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM '.self::TABLE));
    }

    public function testManyDetailsAreReadInOneQueryKeyedByListing(): void
    {
        $table = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(4));
        $players = new TableDetails(PostKind::Players, ['srd-5.2'], ['en'], Seats::of(2));
        $this->store->save(ListingId::of('T-1'), $table);
        $this->store->save(ListingId::of('P-1'), $players);
        $this->store->save(ListingId::of('T-9'), $table);

        $found = $this->store->getMany([ListingId::of('P-1'), ListingId::of('T-2'), ListingId::of('T-1')]);
        ksort($found);

        self::assertEquals(['P-1' => $players, 'T-1' => $table], $found);
        self::assertSame([], $this->store->getMany([ListingId::of('t-1')]), 'Keys compare byte by byte.');
        $queries = $this->connection->queries;
        self::assertSame([], $this->store->getMany([]));
        self::assertSame($queries, $this->connection->queries, 'No listing asks for no query.');
    }

    public function testThePrefixNamesTheTable(): void
    {
        $connection = LookingForGroupDatabase::connect('app_lfg_');
        $store = new DbalTableDetails($connection, 'app_lfg_');
        $details = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(4));

        $store->save(ListingId::of('T-1'), $details);

        self::assertEquals($details, $store->get(ListingId::of('T-1')));
        self::assertSame(1, $connection->fetchOne('SELECT COUNT(*) FROM app_lfg_details'));
    }

    /**
     * @return iterable<string, array{array<literal-string, mixed>, string}>
     */
    public static function unreadableColumns(): iterable
    {
        yield 'an unknown kind' => [['kind' => 'guild'], 'kind'];
        yield 'systems that are not JSON' => [['systems' => 'fate-core'], 'systems'];
        yield 'systems in an object' => [['systems' => '{"0":"fate-core"}'], 'systems'];
        yield 'systems in a map' => [['systems' => '[]', 'languages' => '{"a":"fr"}'], 'languages'];
        yield 'a system that is no string' => [['systems' => '[7]'], 'systems'];
        yield 'a scalar for a list' => [['systems' => '"fate-core"'], 'systems'];
        yield 'a tool in a list' => [['safety_tools' => '[["x-card"]]'], 'safety_tools'];
        yield 'seats that are no integer' => [['seats' => 'four'], 'seats'];
        yield 'a beginners flag of 2' => [['beginners' => 2], 'beginners'];
        yield 'an unknown safety tool' => [['safety_tools' => '["safe-word"]'], 'safety_tools'];
        yield 'an unknown time zone' => [['time_zone' => 'Mars/Olympus', 'slots' => '[[1,"19:00","20:00"]]'], 'time_zone'];
        yield 'a time zone without slots' => [['time_zone' => 'UTC', 'slots' => null], 'slots'];
        yield 'a slot of two values' => [['time_zone' => 'UTC', 'slots' => '[[1,"19:00"]]'], 'slots'];
        yield 'a slot of four values' => [['time_zone' => 'UTC', 'slots' => '[[1,"19:00","20:00","21:00"]]'], 'slots'];
        yield 'a slot whose day is text' => [['time_zone' => 'UTC', 'slots' => '[["1","19:00","20:00"]]'], 'slots'];
        yield 'a slot whose start is a number' => [['time_zone' => 'UTC', 'slots' => '[[1,1140,"20:00"]]'], 'slots'];
        yield 'a slot whose end is a number' => [['time_zone' => 'UTC', 'slots' => '[[1,"19:00",1200]]'], 'slots'];
        yield 'a slot that is no list' => [['time_zone' => 'UTC', 'slots' => '["19:00"]'], 'slots'];
        yield 'a slot in an object' => [['time_zone' => 'UTC', 'slots' => '[{"0":1,"1":"19:00","2":"20:00"}]'], 'slots'];
        yield 'an unknown format' => [['format' => 'west-marches'], 'format'];
    }

    /**
     * @param array<literal-string, mixed> $values
     */
    #[DataProvider('unreadableColumns')]
    public function testAColumnTheBundleDidNotWriteIsRefused(array $values, string $column): void
    {
        $this->insert($values);

        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, $column));

        $this->store->get(ListingId::of('T-1'));
    }

    /**
     * @return iterable<string, array{array<literal-string, mixed>}>
     */
    public static function unreadableRows(): iterable
    {
        yield 'no seat' => [['seats' => 0]];
        yield 'no system' => [['systems' => '[]']];
        yield 'an invalid language' => [['languages' => '["French"]']];
        yield 'an invalid template key' => [['template' => 'Intro']];
        yield 'a slot that ends before it starts' => [['time_zone' => 'UTC', 'slots' => '[[1,"20:00","19:00"]]']];
        yield 'an availability without slot' => [['time_zone' => 'UTC', 'slots' => '[]']];
    }

    /**
     * @param array<literal-string, mixed> $values
     */
    #[DataProvider('unreadableRows')]
    public function testValuesThatMakeNoPostAreRefused(array $values): void
    {
        $this->insert($values);

        try {
            $this->store->get(ListingId::of('T-1'));
            self::fail('A row of invalid values was read.');
        } catch (StoredRowUnreadable $storedRowUnreadable) {
            self::assertSame('A row of "tilttek_lfg_details" holds values looking-for-group does not write.', $storedRowUnreadable->getMessage());
            self::assertInstanceOf(InvalidPost::class, $storedRowUnreadable->getPrevious());
        }
    }

    public function testAManyReadRefusesAnUnreadableRowToo(): void
    {
        $this->insert(['kind' => 'guild']);

        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'kind'));

        $this->store->getMany([ListingId::of('T-1')]);
    }

    public function testSeatsAndTheFlagAreReadFromTheDigitsSomeDriversHandBack(): void
    {
        $this->insert(['seats' => '4', 'beginners' => '1']);

        $details = $this->store->get(ListingId::of('T-1'));

        self::assertSame(4, $details?->seats->count);
        self::assertTrue($details->forBeginners);
    }

    /**
     * @param array<literal-string, mixed> $values
     */
    private function insert(array $values): void
    {
        $this->connection->insert(self::TABLE, $values + [
            'listing' => 'T-1',
            'kind' => 'table',
            'systems' => '["fate-core"]',
            'languages' => '["fr"]',
            'seats' => 4,
            'beginners' => 0,
            'safety_tools' => '[]',
            'time_zone' => null,
            'slots' => null,
            'format' => null,
            'template' => null,
        ]);
    }
}
