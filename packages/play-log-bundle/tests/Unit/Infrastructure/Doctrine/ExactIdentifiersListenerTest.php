<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tilttek\PlayLogBundle\Domain\Model\PlayRecord;
use Tilttek\PlayLogBundle\Domain\Model\RefusalRecord;
use Tilttek\PlayLogBundle\Domain\Model\SeatRecord;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;

#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(PlayRecord::class)]
#[CoversClass(RefusalRecord::class)]
#[CoversClass(SeatRecord::class)]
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
            'PlayRecord.game',
            'PlayRecord.group',
            'PlayRecord.id',
            'PlayRecord.recordedBy',
            'RefusalRecord.member',
            'SeatRecord.member',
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
