<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Index\IndexedColumn;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;

#[CoversClass(LookingForGroupTables::class)]
final class LookingForGroupTablesTest extends TestCase
{
    public function testTheTablesAreNamedUnderThePrefix(): void
    {
        self::assertSame('tilttek_lfg_details', LookingForGroupTables::details());
        self::assertSame('tilttek_lfg_application_message', LookingForGroupTables::messages());
        self::assertSame('a_details', LookingForGroupTables::details('a_'));
        self::assertSame('a_application_message', LookingForGroupTables::messages('a_'));
        $longest = 'a'.str_repeat('b', 39);
        self::assertSame($longest.'details', LookingForGroupTables::details($longest));
    }

    #[TestWith([''])]
    #[TestWith(['_lfg_'])]
    #[TestWith(['1lfg_'])]
    #[TestWith(['Lfg_'])]
    #[TestWith(['lfg-'])]
    #[TestWith(["lfg_\n"])]
    #[TestWith(['abcdefghijabcdefghijabcdefghijabcdefghijk'])]
    public function testAPrefixThatIsNoPlainIdentifierIsRefused(string $prefix): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('A table prefix is a lowercase letter then up to 39 lowercase letters, digits or "_".'));

        LookingForGroupTables::messages($prefix);
    }

    public function testTheDetailsTableKeepsOneRowPerListing(): void
    {
        $table = LookingForGroupTables::configure(Schema::editor()->create())->getTable('tilttek_lfg_details');

        self::assertSame(
            ['listing', 'kind', 'systems', 'languages', 'seats', 'beginners', 'safety_tools', 'time_zone', 'slots', 'format', 'template'],
            array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $table->getColumns()),
        );
        self::assertSame(['listing'], array_map(static fn (UnqualifiedName $name): string => $name->toString(), $table->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
        self::assertSame(64, $table->getColumn('listing')->getLength());
        self::assertSame(16, $table->getColumn('kind')->getLength());
        self::assertSame(64, $table->getColumn('time_zone')->getLength());
        self::assertSame(16, $table->getColumn('format')->getLength());
        self::assertSame(64, $table->getColumn('template')->getLength());
        self::assertSame(Types::BOOLEAN, $table->getColumn('beginners')->getTypeName());
        self::assertSame(Types::INTEGER, $table->getColumn('seats')->getTypeName());
        self::assertSame(Types::TEXT, $table->getColumn('systems')->getTypeName());

        foreach (['listing', 'kind', 'systems', 'languages', 'seats', 'beginners', 'safety_tools'] as $required) {
            self::assertTrue($table->getColumn($required)->getNotnull(), $required);
        }

        foreach (['time_zone', 'slots', 'format', 'template'] as $optional) {
            self::assertFalse($table->getColumn($optional)->getNotnull(), $optional);
        }
    }

    public function testTheMessagesTableKeepsOneRowPerResponse(): void
    {
        $table = LookingForGroupTables::configure(Schema::editor()->create(), 'app_')->getTable('app_application_message');

        self::assertSame(['response', 'message'], array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $table->getColumns()));
        self::assertSame(['response'], array_map(static fn (UnqualifiedName $name): string => $name->toString(), $table->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
        self::assertSame(64, $table->getColumn('response')->getLength());
        self::assertTrue($table->getColumn('message')->getNotnull());
    }

    public function testTheLedgerIsReadByAuthorListingAndDate(): void
    {
        $table = LookingForGroupTables::configure(Schema::editor()->create(), 'app_', new MySQLPlatform())->getTable('app_ledger');

        self::assertSame(['app_ledger', 'tilttek_lfg_ledger'], [LookingForGroupTables::ledger('app_'), LookingForGroupTables::ledger()]);
        self::assertSame(['kind', 'id', 'listing', 'author', 'written_at'], array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $table->getColumns()));
        self::assertSame(['kind', 'id'], array_map(static fn (UnqualifiedName $name): string => $name->toString(), $table->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
        self::assertSame(Types::DATETIME_IMMUTABLE, $table->getColumn('written_at')->getTypeName());
        self::assertSame(16, $table->getColumn('kind')->getLength());

        foreach (['id', 'listing', 'author'] as $identifier) {
            self::assertSame(64, $table->getColumn($identifier)->getLength(), $identifier);
            self::assertSame('utf8mb4_bin', $table->getColumn($identifier)->getCollation(), $identifier);
        }

        $indexes = [];

        foreach ($table->getIndexes() as $index) {
            $indexes[$index->getObjectName()->toString()] = array_map(static fn (IndexedColumn $column): string => $column->getColumnName()->toString(), $index->getIndexedColumns());
        }

        unset($indexes['primary']);

        self::assertSame(['app_ledger_author' => ['author', 'kind', 'id'], 'app_ledger_listing' => ['listing', 'kind', 'id'], 'app_ledger_written' => ['kind', 'written_at']], $indexes);
    }

    public function testKeysCompareByteByByteOnMysqlOnly(): void
    {
        $mysql = LookingForGroupTables::configure(Schema::editor()->create(), platform: new MySQLPlatform());
        $postgresql = LookingForGroupTables::configure(Schema::editor()->create(), platform: new PostgreSQLPlatform());

        self::assertSame('utf8mb4_bin', $mysql->getTable('tilttek_lfg_details')->getColumn('listing')->getCollation());
        self::assertSame('utf8mb4', $mysql->getTable('tilttek_lfg_details')->getColumn('listing')->getCharset());
        self::assertSame('utf8mb4_bin', $mysql->getTable('tilttek_lfg_application_message')->getColumn('response')->getCollation());
        self::assertSame('utf8mb4_bin', $mysql->getTable('tilttek_lfg_details')->getColumn('template')->getCollation());
        self::assertNull($mysql->getTable('tilttek_lfg_details')->getColumn('time_zone')->getCollation());
        self::assertNull($postgresql->getTable('tilttek_lfg_details')->getColumn('listing')->getCollation());
        self::assertNull(LookingForGroupTables::configure(Schema::editor()->create())->getTable('tilttek_lfg_details')->getColumn('listing')->getCollation());
    }

    public function testATableAlreadyThereIsKept(): void
    {
        $schema = LookingForGroupTables::configure(Schema::editor()->create());

        self::assertSame($schema, LookingForGroupTables::configure($schema));
        self::assertCount(3, $schema->getTables());
    }
}
