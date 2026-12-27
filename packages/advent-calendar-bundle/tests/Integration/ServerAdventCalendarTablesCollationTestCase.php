<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendarBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\AdventCalendarTables;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\OpeningsSchemaListener;

/**
 * The tables of the version before, whose columns took the default collation of the server, brought to those of the
 * schema listener with their rows.
 */
abstract class ServerAdventCalendarTablesCollationTestCase extends TestCase
{
    private ?Connection $connection = null;

    #[Override]
    protected function tearDown(): void
    {
        $this->connection?->close();
        $this->connection = null;
    }

    public function testAnInstallOfTheVersionBeforeIsMigratedWithItsRowsKept(): void
    {
        $connection = $this->connection();
        $manager = $connection->createSchemaManager();
        $rows = [];

        foreach (AdventCalendarTables::configure(Schema::editor()->create())->getTables() as $table) {
            $name = $table->getObjectName()->getUnqualifiedName()->getValue();
            $connection->executeStatement('DROP TABLE IF EXISTS '.$name);
            $manager->createTable($table);
            $connection->insert($name, $this->row($connection, $table, 'ada'));
            $connection->insert($name, $this->row($connection, $table, 'müller'));
            $rows[$name] = $connection->fetchAllAssociative('SELECT * FROM '.$name);
        }

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $event = new GenerateSchemaEventArgs($entityManager, Schema::editor()->create());
        new OpeningsSchemaListener($connection)->postGenerateSchema($event);

        foreach ($event->getSchema()->getTables() as $table) {
            $name = $table->getObjectName()->getUnqualifiedName()->getValue();
            $manager->alterTable($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table));

            self::assertTrue($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table)->isEmpty(), $name);
            self::assertEqualsCanonicalizing($rows[$name], $connection->fetchAllAssociative('SELECT * FROM '.$name), $name);

            foreach (['Ada', 'adà', 'muller'] as $near) {
                $connection->insert($name, $this->row($connection, $table, $near));
            }
        }

        foreach (['ada', 'Ada', 'adà', 'muller', 'müller'] as $identifier) {
            self::assertSame([$identifier], $connection->fetchFirstColumn('SELECT member FROM '.AdventCalendarTables::OPENINGS.' WHERE member = ?', [$identifier]));
        }
    }

    /**
     * The variables that may hold the URL of the server, the first one set being the one.
     *
     * @return list<string>
     */
    abstract protected static function variables(): array;

    /**
     * A row whose every identifier and code is the text.
     *
     * @return array<string, int|string>
     */
    private function row(Connection $connection, Table $table, string $text): array
    {
        $row = [];

        foreach ($table->getColumns() as $column) {
            if (!$column->getAutoincrement()) {
                $row[$connection->quoteSingleIdentifier($column->getObjectName()->getIdentifier()->getValue())] = match ($column->getTypeName()) {
                    Types::STRING => $text,
                    Types::TEXT, Types::JSON => '{}',
                    Types::DATETIME_IMMUTABLE, Types::DATETIME_UTC_IMMUTABLE => '2026-12-01 10:00:00',
                    default => 1,
                };
            }
        }

        return $row;
    }

    private function connection(): Connection
    {
        foreach (static::variables() as $variable) {
            $url = getenv($variable);

            if (\is_string($url) && '' !== $url) {
                return $this->connection ??= DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url));
            }
        }

        self::markTestSkipped(\sprintf('No server: set %s.', implode(' or ', static::variables())));
    }
}
