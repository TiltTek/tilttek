<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsSchemaListener;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;

/**
 * The default collation of MySQL 8 and MariaDB folds case and accents: two identifiers that PHP tells apart would share
 * their rows.
 */
#[CoversClass(LeaderboardsTables::class)]
#[CoversClass(LeaderboardsSchemaListener::class)]
final class LeaderboardsTablesCollationTest extends TestCase
{
    /**
     * @return iterable<string, array{?AbstractPlatform, ?string}>
     */
    public static function platforms(): iterable
    {
        yield 'MySQL' => [new MySQLPlatform(), 'utf8mb4_bin'];
        yield 'MariaDB' => [new MariaDBPlatform(), 'utf8mb4_bin'];
        yield 'PostgreSQL' => [new PostgreSQLPlatform(), null];
        yield 'SQLite' => [new SQLitePlatform(), null];
        yield 'no platform' => [null, null];
    }

    #[DataProvider('platforms')]
    public function testTheIdentifiersAndTheCodesTakeTheCollationOfThePlatform(?AbstractPlatform $platform, ?string $collation): void
    {
        foreach (LeaderboardsTables::configure(Schema::editor()->create(), platform: $platform)->getTables() as $table) {
            foreach ($table->getColumns() as $column) {
                $name = $column->getObjectName()->toString();

                if (Types::STRING === $column->getTypeName()) {
                    // A pseudonym is shown, never looked up.
                    self::assertSame('pseudonym' === $name ? null : $collation, $column->getCollation(), $table->getObjectName()->toString().'.'.$name);
                }
            }
        }
    }

    /**
     * The platform is read from the server's version, without a server.
     */
    public function testTheListenerGivesThePlatformOfItsConnection(): void
    {
        foreach ([['pdo_mysql', '8.4.0', 'utf8mb4_bin'], ['pdo_mysql', '11.8.0-MariaDB', 'utf8mb4_bin'], ['pdo_pgsql', '17.0', null]] as [$driver, $version, $collation]) {
            $connection = DriverManager::getConnection(['driver' => $driver, 'serverVersion' => $version]);
            $entityManager = self::createStub(EntityManagerInterface::class);
            $entityManager->method('getConnection')->willReturn($connection);
            $event = new GenerateSchemaEventArgs($entityManager, Schema::editor()->create());

            new LeaderboardsSchemaListener($connection)->postGenerateSchema($event);

            self::assertSame($collation, $event->getSchema()->getTable(LeaderboardsTables::SCORES)->getColumn('member')->getCollation(), $version);
        }
    }
}
