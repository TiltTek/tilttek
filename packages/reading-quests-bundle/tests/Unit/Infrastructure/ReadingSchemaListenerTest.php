<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingSchemaListener;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;

#[CoversClass(ReadingSchemaListener::class)]
#[CoversClass(ReadingTables::class)]
final class ReadingSchemaListenerTest extends TestCase
{
    public function testTheTablesJoinTheSchemaOfTheirConnectionOnly(): void
    {
        $readings = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $other = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        $event = new GenerateSchemaEventArgs($this->entityManager($readings), Schema::editor()->create());
        new ReadingSchemaListener($readings)->postGenerateSchema($event);
        self::assertSame([ReadingTables::GOALS, ReadingTables::READINGS], $this->names($event->getSchema()));

        $withBooks = new GenerateSchemaEventArgs($this->entityManager($readings), Schema::editor()->create());
        new ReadingSchemaListener($readings, true)->postGenerateSchema($withBooks);
        self::assertSame([ReadingTables::BOOKS, ReadingTables::GOALS, ReadingTables::READINGS], $this->names($withBooks->getSchema()));

        $elsewhere = new GenerateSchemaEventArgs($this->entityManager($other), Schema::editor()->create());
        new ReadingSchemaListener($readings, true)->postGenerateSchema($elsewhere);
        self::assertSame([], $elsewhere->getSchema()->getTables());
    }

    public function testATableTheSchemaHasIsLeftAsItIs(): void
    {
        $platform = new SQLitePlatform();
        $mine = Table::editor()->setUnquotedName(ReadingTables::GOALS)->addColumn(Column::editor()->setUnquotedName('mine')->setTypeName('string')->setLength(10)->create())->create();

        $again = ReadingTables::configure(Schema::editor()->addTable($mine)->create(), $platform, false);

        self::assertSame([ReadingTables::GOALS, ReadingTables::READINGS], $this->names($again));
        self::assertCount(1, $again->getTable(ReadingTables::GOALS)->getColumns());
        self::assertEquals(ReadingTables::tables($platform, false)[ReadingTables::READINGS]->getColumns(), $again->getTable(ReadingTables::READINGS)->getColumns());
    }

    public function testTheTablesAsPostgreSqlCreatesThem(): void
    {
        $platform = new PostgreSQLPlatform();

        self::assertSame([
            'CREATE TABLE tilttek_reading_progress (reader VARCHAR(128) NOT NULL, book VARCHAR(128) NOT NULL, reading INT NOT NULL, progress VARCHAR(1024) NOT NULL, version INT NOT NULL, unit VARCHAR(16) DEFAULT NULL, total INT DEFAULT NULL, PRIMARY KEY (reader, book, reading))',
            'CREATE TABLE tilttek_reading_goal (member VARCHAR(128) NOT NULL, year INT NOT NULL, target INT NOT NULL, unit VARCHAR(16) DEFAULT NULL, PRIMARY KEY (member, year))',
            'CREATE TABLE tilttek_reading_book (id VARCHAR(128) NOT NULL, pages INT DEFAULT NULL, facts TEXT NOT NULL, PRIMARY KEY (id))',
        ], $platform->getCreateTablesSQL(array_values(ReadingTables::tables($platform, true))));
    }

    public function testOnMySqlAndMariaDbTheIdentifiersCompareByteByByte(): void
    {
        foreach ([new MySQLPlatform(), new MariaDBPlatform()] as $platform) {
            $sql = $platform->getCreateTablesSQL(array_values(ReadingTables::tables($platform, true)));

            self::assertSame([
                'CREATE TABLE tilttek_reading_progress (reader VARCHAR(128) NOT NULL COLLATE `utf8mb4_bin`, book VARCHAR(128) NOT NULL COLLATE `utf8mb4_bin`, reading INT NOT NULL, progress VARCHAR(1024) NOT NULL COLLATE `utf8mb4_bin`, version INT NOT NULL, unit VARCHAR(16) DEFAULT NULL COLLATE `utf8mb4_bin`, total INT DEFAULT NULL, PRIMARY KEY (reader, book, reading))',
                'CREATE TABLE tilttek_reading_goal (member VARCHAR(128) NOT NULL COLLATE `utf8mb4_bin`, year INT NOT NULL, target INT NOT NULL, unit VARCHAR(16) DEFAULT NULL COLLATE `utf8mb4_bin`, PRIMARY KEY (member, year))',
                'CREATE TABLE tilttek_reading_book (id VARCHAR(128) NOT NULL COLLATE `utf8mb4_bin`, pages INT DEFAULT NULL, facts LONGTEXT NOT NULL, PRIMARY KEY (id))',
            ], array_map(static fn (string $statement): string => preg_replace('/ DEFAULT CHARACTER SET .*$/', '', $statement) ?? $statement, $sql));
        }
    }

    /**
     * @return list<string>
     */
    private function names(Schema $schema): array
    {
        $names = array_map(static fn (Table $table): string => $table->getObjectName()->toString(), $schema->getTables());
        sort($names);

        return $names;
    }

    private function entityManager(Connection $connection): EntityManager
    {
        $configuration = ORMSetup::createAttributeMetadataConfig([], true);
        $configuration->enableNativeLazyObjects(true);

        return new EntityManager($connection, $configuration);
    }
}
