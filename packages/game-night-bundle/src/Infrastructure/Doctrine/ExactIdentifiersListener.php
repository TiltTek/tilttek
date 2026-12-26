<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\GameNightBundle\Domain\Model\CandidateRecord;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;

/**
 * Makes the identifiers compare byte for byte on MySQL and MariaDB, whose default collations fold case: the library reads
 * `Alix` and `alix` as two members. The other platforms compare exactly already.
 */
final class ExactIdentifiersListener
{
    private const array FIELDS = [
        NightRecord::class => ['id', 'venue', 'host'],
        TableRecord::class => ['tableId', 'game', 'leader'],
        CandidateRecord::class => ['game'],
        RegistrationRecord::class => ['member', 'tableId', 'vote'],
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
