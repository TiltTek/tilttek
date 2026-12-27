<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\ExactIdentifiersListener;

/**
 * The eight tables, as the migrations of an application would create them from the mapping.
 */
final class Database
{
    private function __construct()
    {
    }

    /**
     * @param class-string<Connection> $wrapper
     */
    public static function sqlite(string $wrapper = Connection::class, bool $foreignKeys = true): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => $wrapper], new Configuration()->setMiddlewares($foreignKeys ? [new EnableForeignKeys()] : []));
        self::create($connection);

        return $connection;
    }

    public static function manager(Connection $connection): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__.'/../../../src/Domain/Model'], true);
        $config->enableNativeLazyObjects(true);

        $manager = new EntityManager($connection, $config);
        $manager->getEventManager()->addEventListener(Events::loadClassMetadata, new ExactIdentifiersListener());

        return $manager;
    }

    /**
     * Drops the tables of the bundle and creates them again.
     */
    public static function create(Connection $connection): void
    {
        $manager = self::manager($connection);
        $tool = new SchemaTool($manager);
        $classes = $manager->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($classes);
        $tool->createSchema($classes);
    }
}
