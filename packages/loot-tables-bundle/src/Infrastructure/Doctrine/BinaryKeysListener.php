<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;

/**
 * Gives what the application names in the table of the draws the binary collation of MySQL and MariaDB as the ORM loads
 * its metadata, so that the schema it generates, and the migration `doctrine:migrations:diff` writes, compare it byte by
 * byte, as `phil/commerce-bundle` does: the draws of the order `A-1` are never listed for `a-1`, nor the units of two
 * lines mixed. PostgreSQL's default collations are deterministic and SQLite compares bytes: their columns keep the
 * default, and the mapping stays the same for every platform.
 */
final readonly class BinaryKeysListener
{
    /**
     * The fields that compare byte by byte, by entity.
     */
    public const array FIELDS = [
        LootDraw::class => ['orderNumber', 'line', 'option', 'drawer'],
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
