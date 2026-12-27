<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tilttek\GameNightBundle\Domain\Model\CandidateRecord;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;

#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(CandidateRecord::class)]
#[CoversClass(NightRecord::class)]
#[CoversClass(RegistrationRecord::class)]
#[CoversClass(TableRecord::class)]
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
            'CandidateRecord.game',
            'NightRecord.host',
            'NightRecord.id',
            'NightRecord.venue',
            'RegistrationRecord.member',
            'RegistrationRecord.tableId',
            'RegistrationRecord.vote',
            'TableRecord.game',
            'TableRecord.leader',
            'TableRecord.tableId',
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
