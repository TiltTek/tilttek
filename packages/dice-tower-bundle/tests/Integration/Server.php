<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Integration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\BinaryKeysListener;

/**
 * The entities of the bundle on the real server a variable names. Without it, the test is skipped.
 */
final class Server
{
    private function __construct()
    {
    }

    /**
     * An entity manager whose tables are created again, empty.
     */
    public static function fresh(string $variable): EntityManager
    {
        $entityManager = self::entityManager($variable);
        self::createTables($entityManager, $entityManager);

        return $entityManager;
    }

    /**
     * An entity manager whose tables are those of the version before, whose keys kept the default collation.
     */
    public static function before(string $variable): EntityManager
    {
        $entityManager = self::entityManager($variable);
        $before = self::entityManager($variable, false);
        self::createTables($entityManager, $before);
        $before->getConnection()->close();

        return $entityManager;
    }

    /**
     * Only the bundle's tables: the server is shared with the tests of other packages.
     */
    private static function createTables(EntityManager $entityManager, EntityManager $mapping): void
    {
        $manager = $entityManager->getConnection()->createSchemaManager();

        foreach (new SchemaTool($mapping)->getSchemaFromMetadata($mapping->getMetadataFactory()->getAllMetadata())->getTables() as $table) {
            $entityManager->getConnection()->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }
    }

    private static function entityManager(string $variable, bool $binary = true): EntityManager
    {
        $url = getenv($variable);

        if (!\is_string($url) || '' === $url) {
            TestCase::markTestSkipped(\sprintf('Set %s to run this test against a real server.', $variable));
        }

        $configuration = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2).'/src/Domain/Model'], true);
        $configuration->enableNativeLazyObjects(true);

        $entityManager = new EntityManager(DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url), $configuration), $configuration);

        if ($binary) {
            $entityManager->getEventManager()->addEventListener(Events::loadClassMetadata, new BinaryKeysListener());
        }

        return $entityManager;
    }
}
