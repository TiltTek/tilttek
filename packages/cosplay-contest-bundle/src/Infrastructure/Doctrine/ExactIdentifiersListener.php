<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Tilttek\CosplayContestBundle\Domain\Model\ContestantRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Domain\Model\DivisionRecord;
use Tilttek\CosplayContestBundle\Domain\Model\EntryRecord;
use Tilttek\CosplayContestBundle\Domain\Model\JudgeRecord;
use Tilttek\CosplayContestBundle\Domain\Model\RecusalRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ScoreRecord;
use Tilttek\CosplayContestBundle\Domain\Model\VoteRecord;

/**
 * Makes the identifiers compare byte for byte on MySQL and MariaDB, whose default collations fold case: the library reads
 * `Alix` and `alix` as two members, two entries. The other platforms compare exactly already.
 */
final class ExactIdentifiersListener
{
    private const array FIELDS = [
        ContestRecord::class => ['id'],
        DivisionRecord::class => ['id'],
        EntryRecord::class => ['id', 'division', 'registeredBy'],
        ContestantRecord::class => ['person'],
        JudgeRecord::class => ['division', 'person'],
        ScoreRecord::class => ['judge'],
        RecusalRecord::class => ['judge'],
        VoteRecord::class => ['badge', 'entry'],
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
