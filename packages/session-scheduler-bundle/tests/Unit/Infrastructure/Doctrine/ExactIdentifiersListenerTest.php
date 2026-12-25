<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\PlayerRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReminderRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReplyRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SeriesRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Database;

#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(SeriesRecord::class)]
#[CoversClass(PlayerRecord::class)]
#[CoversClass(SessionRecord::class)]
#[CoversClass(ReplyRecord::class)]
#[CoversClass(ReminderRecord::class)]
#[CoversClass(FeedRecord::class)]
final class ExactIdentifiersListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{'pdo_mysql'|'pdo_pgsql'|'pdo_sqlite', string, ?string}>
     */
    public static function platforms(): iterable
    {
        yield 'MySQL' => ['pdo_mysql', '8.4.0', 'utf8mb4_0900_bin'];
        yield 'MariaDB' => ['pdo_mysql', '11.4.0-MariaDB', 'utf8mb4_nopad_bin'];
        yield 'PostgreSQL' => ['pdo_pgsql', '17', null];
        yield 'SQLite' => ['pdo_sqlite', '3', null];
    }

    /**
     * @param 'pdo_mysql'|'pdo_pgsql'|'pdo_sqlite' $driver
     */
    #[DataProvider('platforms')]
    public function testTheIdentifiersCompareByteForByte(string $driver, string $version, ?string $collation): void
    {
        $connection = DriverManager::getConnection(['driver' => $driver, 'serverVersion' => $version, 'memory' => true]);
        $collated = [];

        foreach (Database::manager($connection)->getMetadataFactory()->getAllMetadata() as $metadata) {
            foreach ($metadata->getFieldNames() as $field) {
                $options = $metadata->getFieldMapping($field)->options ?? [];

                if ([] !== $options) {
                    self::assertSame(['charset' => 'utf8mb4', 'collation' => $collation], $options);
                    $collated[] = substr((string) strrchr($metadata->getName(), '\\'), 1).'.'.$field;
                }
            }
        }

        sort($collated);

        self::assertSame(null === $collation ? [] : [
            'FeedRecord.member',
            'PlayerRecord.member',
            'ReminderRecord.member',
            'ReplyRecord.member',
            'SeriesRecord.campaign',
            'SeriesRecord.gameMaster',
            'SeriesRecord.id',
            'SessionRecord.gameMaster',
            'SessionRecord.id',
        ], $collated);
    }

    public function testTheEntitiesOfTheApplicationAreLeftAsTheyAre(): void
    {
        $metadata = new ClassMetadata(stdClass::class);
        $metadata->mapField(['fieldName' => 'id', 'type' => 'string']);
        new ExactIdentifiersListener()->loadClassMetadata(new LoadClassMetadataEventArgs($metadata, Database::manager(DriverManager::getConnection(['driver' => 'pdo_mysql', 'serverVersion' => '8.4.0']))));

        self::assertNull($metadata->getFieldMapping('id')->options);
    }

    public function testAnEntityOfTheApplicationOpensNoConnection(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::never())->method('getConnection');

        new ExactIdentifiersListener()->loadClassMetadata(new LoadClassMetadataEventArgs(new ClassMetadata(self::class), $manager));
    }
}
