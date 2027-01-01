<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Profile;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProfileStore;

/**
 * Two connections change the profile of one member at the same moment: the second waits for the first, and starts from
 * what it wrote.
 */
abstract class ServerProfileLockTestCase extends TestCase
{
    private Connection $one;

    private Connection $two;

    private ResourceReference $member;

    #[Override]
    protected function setUp(): void
    {
        $this->one = $this->connection();
        $this->two = $this->connection();
        $this->two->executeStatement(static::waitASecond());

        $this->member = ResourceReference::of('member', '1');
        $manager = $this->one->createSchemaManager();

        foreach (BadgesTables::configure(Schema::editor()->create(), $this->one->getDatabasePlatform())->getTables() as $table) {
            $this->one->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        if (isset($this->one, $this->two)) {
            $this->one->close();
            $this->two->close();
        }
    }

    public function testAGestureWaitsForTheOneUnderWay(): void
    {
        $first = new DbalProfileStore($this->one);
        $second = new DbalProfileStore($this->two);

        // The row is there, then it is not: both gestures meet all the same.
        foreach ([new Profile($this->member, ['first']), new Profile($this->member)] as $start) {
            $first->save($start);
            $waited = false;

            $first->update($this->member, function (Profile $profile) use ($second, &$waited): Profile {
                try {
                    $second->update($this->member, static fn (Profile $profile): Profile => $profile->show('second'));
                } catch (DriverException) {
                    $waited = true;
                }

                return $profile->hide('first')->show('third');
            });

            self::assertTrue($waited);
            self::assertSame(['third', 'second'], $second->update($this->member, static fn (Profile $profile): Profile => $profile->show('second'))->shown);
            self::assertSame(['third', 'second'], $first->get($this->member)->shown);
        }
    }

    public function testAGestureInATransactionAlreadyOpenStartsFromTheLastProfile(): void
    {
        $first = new DbalProfileStore($this->one);
        $second = new DbalProfileStore($this->two);
        $first->save(new Profile($this->member, ['first', 'second']));

        $this->two->beginTransaction();
        self::assertSame(['first', 'second'], $second->get($this->member)->shown);
        $first->update($this->member, static fn (Profile $profile): Profile => $profile->hide('first'));

        try {
            self::assertSame(['second', 'third'], $second->update($this->member, static fn (Profile $profile): Profile => $profile->show('third'))->shown);
        } catch (DriverException $driverException) {
            // MariaDB, since 11.6, ends a transaction that writes a row changed since it read it: nothing comes back.
            self::assertInstanceOf(MariaDBPlatform::class, $this->two->getDatabasePlatform(), $driverException->getMessage());
            self::assertSame(['second'], $first->get($this->member)->shown);

            return;
        }

        $this->one->executeStatement(static::waitASecond());

        try {
            $first->update($this->member, static fn (Profile $profile): Profile => $profile->hide('second'));
            self::fail('The row is free before the end of the transaction of the application.');
        } catch (DriverException) {
        }

        $this->two->commit();
        self::assertSame(['third'], $first->update($this->member, static fn (Profile $profile): Profile => $profile->hide('second'))->shown);
    }

    /**
     * The variables that may hold the URL of the server, the first one set being the one.
     *
     * @return list<string>
     */
    abstract protected static function variables(): array;

    /**
     * The statement after which the connection waits a second for a lock, then fails.
     */
    abstract protected static function waitASecond(): string;

    private function connection(): Connection
    {
        foreach (static::variables() as $variable) {
            $url = getenv($variable);

            if (\is_string($url) && '' !== $url) {
                return DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql'])->parse($url));
            }
        }

        self::markTestSkipped('No server: set '.implode(' or ', static::variables()).'.');
    }
}
