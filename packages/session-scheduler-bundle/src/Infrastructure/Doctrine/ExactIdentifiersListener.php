<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\PlayerRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReminderRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReplyRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SeriesRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;

/**
 * Makes the identifiers compare byte for byte on MySQL and MariaDB, whose default collations fold case: the library reads
 * `Alix` and `alix` as two members. The other platforms compare exactly already.
 */
final class ExactIdentifiersListener
{
    private const array FIELDS = [
        SeriesRecord::class => ['id', 'campaign', 'gameMaster'],
        PlayerRecord::class => ['member'],
        SessionRecord::class => ['id', 'gameMaster'],
        ReplyRecord::class => ['member'],
        ReminderRecord::class => ['member'],
        FeedRecord::class => ['member'],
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
