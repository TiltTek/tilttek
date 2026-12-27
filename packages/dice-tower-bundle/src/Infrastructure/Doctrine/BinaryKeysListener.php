<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * Gives what the application names in the log of the towers the binary collation of MySQL and MariaDB as the ORM
 * loads its metadata, so that the schema it generates, and the migration `doctrine:migrations:diff` writes, compare it
 * byte by byte: the tables `Friday` and `friday` never share a tower.
 * PostgreSQL's default collations are deterministic and SQLite compares bytes: their columns keep the default, and the
 * mapping stays the same for every platform.
 */
final readonly class BinaryKeysListener
{
    /**
     * The fields that compare byte by byte, by entity.
     */
    public const array FIELDS = [
        TowerDrop::class => ['table', 'roller'],
        TowerCursor::class => ['table'],
    ];

    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        $fields = self::FIELDS[$metadata->getName()] ?? [];

        if ([] === $fields || !$event->getObjectManager()->getConnection()->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            return;
        }

        foreach ($fields as $field) {
            $mapping = $metadata->getFieldMapping($field);
            $mapping->options = [...$mapping->options ?? [], 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_bin'];
        }
    }
}
