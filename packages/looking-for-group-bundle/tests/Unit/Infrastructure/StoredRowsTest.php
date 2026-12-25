<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;

#[CoversClass(StoredRows::class)]
#[CoversClass(StoredRowUnreadable::class)]
#[UsesClass(LookingForGroupTables::class)]
final class StoredRowsTest extends TestCase
{
    private const string TABLE = 'tilttek_lfg_application_message';

    public function testAnInsertSaysWhetherItWroteTheRow(): void
    {
        $connection = LookingForGroupDatabase::connect();

        self::assertTrue(StoredRows::insert($connection, 'tilttek_lfg_application_message', ['response' => 'R-1', 'message' => 'First']));
        self::assertFalse(StoredRows::insert($connection, 'tilttek_lfg_application_message', ['response' => 'R-1', 'message' => 'Second']));
        self::assertSame('First', $connection->fetchOne('SELECT message FROM tilttek_lfg_application_message'));
    }

    public function testAnUpsertInsertsOnceThenUpdates(): void
    {
        $connection = LookingForGroupDatabase::connect();

        StoredRows::upsert($connection, self::TABLE, ['response' => 'R-1'], ['message' => 'one']);
        StoredRows::upsert($connection, self::TABLE, ['response' => 'R-1'], ['message' => 'two']);

        self::assertSame(1, $connection->inserts);
        self::assertSame([['response' => 'R-1', 'message' => 'two']], $connection->fetchAllAssociative('SELECT response, message FROM '.self::TABLE));
    }

    public function testARowThatHeldTheValuesAlreadyIsUpdatedAfterTheRefusedInsert(): void
    {
        $connection = LookingForGroupDatabase::connect();
        StoredRows::upsert($connection, self::TABLE, ['response' => 'R-1'], ['message' => 'one']);
        // As MySQL answers an UPDATE that changes nothing, then a concurrent request's INSERT that came first.
        $connection->unchangedUpdates = 1;

        $connection->beginTransaction();
        StoredRows::upsert($connection, self::TABLE, ['response' => 'R-1'], ['message' => 'two']);
        $connection->commit();

        self::assertSame(2, $connection->inserts);
        self::assertSame([['response' => 'R-1', 'message' => 'two']], $connection->fetchAllAssociative('SELECT response, message FROM '.self::TABLE));
    }

    public function testTheTypesOfTheValuesAreUsed(): void
    {
        $connection = LookingForGroupDatabase::connect();
        $values = ['kind' => 'table', 'systems' => '[]', 'languages' => '[]', 'seats' => 1, 'beginners' => true, 'safety_tools' => '[]'];

        StoredRows::upsert($connection, 'tilttek_lfg_details', ['listing' => 'T-1'], $values, ['beginners' => 'boolean']);
        $connection->unchangedUpdates = 1;
        StoredRows::upsert($connection, 'tilttek_lfg_details', ['listing' => 'T-1'], ['beginners' => false] + $values, ['beginners' => 'boolean']);

        self::assertSame(0, $connection->fetchOne('SELECT beginners FROM tilttek_lfg_details'));
        StoredRows::upsert($connection, 'tilttek_lfg_details', ['listing' => 'T-1'], $values, ['beginners' => 'boolean']);
        self::assertSame(1, $connection->fetchOne('SELECT beginners FROM tilttek_lfg_details'));
    }

    public function testAnInstantIsWrittenInUtcAndReadBackToTheSecond(): void
    {
        self::assertSame('2026-11-01 06:30:00', StoredRows::writeInstant(new DateTimeImmutable('2026-11-01T01:30:00.999999-05:00')));
        // Some drivers hand microseconds back.
        self::assertSame('2026-11-01T06:30:00.000000+00:00', StoredRows::instant(['at' => '2026-11-01 06:30:00.250000'], 'at', 't')->format('Y-m-d\TH:i:s.uP'));
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['yesterday'])]
    #[TestWith(['2026-12-09'])]
    #[TestWith(['2026-02-31 12:00:00'])]
    #[TestWith(['2026-12-09 25:00:00'])]
    public function testAnInstantTheBundleDidNotWriteIsRefused(?string $value): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column('t', 'at'));

        StoredRows::instant(['at' => $value], 'at', 't');
    }

    public function testAListIsWrittenAsCompactJson(): void
    {
        self::assertSame('["fr-ca","é/è"]', StoredRows::json(['fr-ca', 'é/è']));
        self::assertSame('[]', StoredRows::json([]));

        $this->expectException(JsonException::class);

        StoredRows::json(["\xFF"]);
    }

    public function testTextIsReadAsItIs(): void
    {
        self::assertSame('', StoredRows::text(['note' => ''], 'note', self::TABLE));
        self::assertSame('note', StoredRows::textOrNull(['note' => 'note'], 'note', self::TABLE));
        self::assertNull(StoredRows::textOrNull(['note' => null], 'note', self::TABLE));
        self::assertNull(StoredRows::textOrNull([], 'note', self::TABLE));

        $this->expectExceptionObject(new StoredRowUnreadable('The column "note" of a row of "tilttek_lfg_application_message" holds a value looking-for-group does not write.'));

        StoredRows::textOrNull(['note' => 5], 'note', self::TABLE);
    }

    public function testTextThatIsMissingIsRefused(): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'note'));

        StoredRows::text([], 'note', self::TABLE);
    }

    public function testAnIntegerIsReadFromANumberOrItsDigits(): void
    {
        self::assertSame(7, StoredRows::integer(['n' => 7], 'n', self::TABLE));
        self::assertSame(7, StoredRows::integer(['n' => '7'], 'n', self::TABLE));
        self::assertSame(-1, StoredRows::integer(['n' => '-1'], 'n', self::TABLE));
        self::assertSame(123_456_789_012_345_678, StoredRows::integer(['n' => '123456789012345678'], 'n', self::TABLE));
    }

    #[TestWith(['seven'])]
    #[TestWith(['7 '])]
    #[TestWith(["7\n"])]
    #[TestWith([' 7'])]
    #[TestWith(['7.5'])]
    #[TestWith(['1234567890123456789'])]
    #[TestWith([''])]
    #[TestWith([7.0])]
    #[TestWith([null])]
    public function testAnIntegerTheBundleDidNotWriteIsRefused(mixed $value): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'n'));

        StoredRows::integer(['n' => $value], 'n', self::TABLE);
    }

    public function testABooleanIsReadFromWhatEachDriverHandsBack(): void
    {
        foreach ([true, 1, '1'] as $true) {
            self::assertTrue(StoredRows::boolean(['b' => $true], 'b', self::TABLE));
        }

        foreach ([false, 0, '0'] as $false) {
            self::assertFalse(StoredRows::boolean(['b' => $false], 'b', self::TABLE));
        }
    }

    #[TestWith([null])]
    #[TestWith([2])]
    #[TestWith(['t'])]
    #[TestWith(['true'])]
    #[TestWith([''])]
    #[TestWith([1.0])]
    public function testABooleanTheBundleDidNotWriteIsRefused(mixed $value): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'b'));

        StoredRows::boolean(['b' => $value], 'b', self::TABLE);
    }

    public function testAJsonListIsReadBack(): void
    {
        self::assertSame([], StoredRows::list(['l' => '[]'], 'l', self::TABLE));
        self::assertSame([[1, 'a'], 'b'], StoredRows::list(['l' => '[[1,"a"],"b"]'], 'l', self::TABLE));
        self::assertSame(['fr', 'en'], StoredRows::strings(['l' => '["fr","en"]'], 'l', self::TABLE));
    }

    public function testJsonThatDoesNotParseIsRefusedWithItsCause(): void
    {
        try {
            StoredRows::list(['l' => '[1,'], 'l', self::TABLE);
            self::fail('Broken JSON was read.');
        } catch (StoredRowUnreadable $storedRowUnreadable) {
            self::assertSame('The column "l" of a row of "tilttek_lfg_application_message" holds a value looking-for-group does not write.', $storedRowUnreadable->getMessage());
            self::assertInstanceOf(JsonException::class, $storedRowUnreadable->getPrevious());
        }
    }

    #[TestWith(['{}'])]
    #[TestWith(['{"a":1}'])]
    #[TestWith(['{"1":"a"}'])]
    #[TestWith(['"a"'])]
    #[TestWith(['null'])]
    #[TestWith(['7'])]
    public function testJsonThatIsNoListIsRefused(string $json): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'l'));

        StoredRows::list(['l' => $json], 'l', self::TABLE);
    }

    #[TestWith(['[1]'])]
    #[TestWith(['["a",null]'])]
    #[TestWith(['[["a"]]'])]
    public function testAListOfStringsRefusesAnythingElse(string $json): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'l'));

        StoredRows::strings(['l' => $json], 'l', self::TABLE);
    }

    public function testAListThatIsNoTextIsRefused(): void
    {
        $this->expectExceptionObject(StoredRowUnreadable::column(self::TABLE, 'l'));

        StoredRows::list(['l' => null], 'l', self::TABLE);
    }
}
