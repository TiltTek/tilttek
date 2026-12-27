<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;

/**
 * Makes the identifiers compare byte for byte on MySQL and MariaDB, whose default collations fold case: the library reads
 * `Alix` and `alix` as two members. The other platforms compare exactly already.
 */
final class ExactIdentifiersListener
{
    private const array FIELDS = [
        ShelfRecord::class => ['member'],
        CopyRecord::class => ['copyId', 'game'],
        WishRecord::class => ['game'],
        NoteRecord::class => ['game'],
    ];

    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        $fields = self::FIELDS[$metadata->getName()] ?? [];

        if ([] === $fields) {
            return;
        }

        $platform = $event->getObjectManager()->getConnection()->getDatabasePlatform();

        if (!$platform instanceof AbstractMySQLPlatform) {
            return;
        }

        foreach ($fields as $field) {
            // The fields map no other option to keep.
            $metadata->getFieldMapping($field)->options = ['charset' => 'utf8mb4', 'collation' => $platform instanceof MariaDBPlatform ? 'utf8mb4_nopad_bin' : 'utf8mb4_0900_bin'];
        }
    }
}
