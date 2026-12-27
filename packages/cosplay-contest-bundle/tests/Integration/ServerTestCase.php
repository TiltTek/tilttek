<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\TransactionIsolationLevel;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Component\Process\Process;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Domain\Model\VoteRecord;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Rows;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;
use Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Doctrine\ShowStoreTestCase;

/**
 * The contract of the store on a real server, then what two requests at once do: a second connection stands for another
 * request, and separate processes send theirs at the same instant.
 */
abstract class ServerTestCase extends ShowStoreTestCase
{
    private string $url = '';

    private ?Connection $connection = null;

    private ?Connection $second = null;

    /**
     * The variables of the server's URL, the package's own first.
     *
     * @return list<string>
     */
    abstract protected static function variables(): array;

    /**
     * Makes the server say that the transaction lost a deadlock.
     */
    abstract protected static function deadlock(Connection $connection): void;

    #[Override]
    protected function setUp(): void
    {
        $this->url = ServerDatabase::url(...static::variables()) ?? self::markTestSkipped(\sprintf('Set %s, or run phil-dev services, to test against a real server.', implode(' or ', static::variables())));
        $this->connection = ServerDatabase::connect($this->url);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->connection?->close();
        $this->second?->close();
        $this->connection = null;
        $this->second = null;
    }

    public function testAMigrationGeneratedAgainChangesNothing(): void
    {
        // The packages of the monorepo share one database.
        $this->connection()->getConfiguration()->setSchemaAssetsFilter(static fn (string $name): bool => str_starts_with($name, 'tilttek_cosplay_contest_'));
        $manager = Database::manager($this->connection());
        $classes = $manager->getMetadataFactory()->getAllMetadata();

        self::assertCount(8, $classes);
        self::assertSame([], new SchemaTool($manager)->getUpdateSchemaSql($classes));
    }

    public function testTheLastPlaceIsGivenOnce(): void
    {
        $site = $this->site();
        $site->open(Site::contest(divisions: [new Division('solo', 'Solo', 1)]));

        self::assertSame(['registered', 'waitlisted', 'waitlisted', 'waitlisted'], $this->race('enter', ['e-1 ada', 'e-2 bob', 'e-3 cleo', 'e-4 dan']));
        self::assertCount(1, $site->show()->registrations->registered());
    }

    public function testAPersonEntersOnceWhateverTheyClick(): void
    {
        $site = $this->site();
        $site->open(Site::contest(divisions: [new Division('solo', 'Solo')]));

        self::assertSame([RegistrationRefused::class, RegistrationRefused::class, RegistrationRefused::class, 'registered'], $this->race('enter', ['e-1 ada', 'e-2 ada', 'e-3 ada', 'e-4 ada']));
        self::assertCount(1, $site->show()->registrations->all());
    }

    public function testABadgeVotesOnceWhateverTheRequestsAtOnce(): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');

        self::assertSame(['kept', 'voted', 'voted', 'voted'], $this->race('vote', ['e-1 badge-7', 'e-2 again-7', 'e-1 again-7', 'e-2 badge-7']));
        self::assertSame(1, Rows::integer($this->connection()->fetchOne('SELECT COUNT(*) FROM '.VoteRecord::TABLE)));
    }

    /**
     * The application read something in its transaction before: the change still starts from the contest as it is now.
     */
    public function testAChangeInATransactionThatAlreadyReadSeesTheOthers(): void
    {
        $site = $this->site();
        $site->open(Site::contest(divisions: [new Division('solo', 'Solo', 2)]));
        $site->jury->seat('gala', 'solo', 'jo', true);

        $connection = $this->connection();
        $connection->setTransactionIsolation($connection->getDatabasePlatform() instanceof AbstractMySQLPlatform ? TransactionIsolationLevel::REPEATABLE_READ : TransactionIsolationLevel::READ_COMMITTED);
        $connection->beginTransaction();
        self::assertSame([], $site->statuses());

        $other = $this->other();
        $other->enter('e-1', division: 'solo');
        $other->enter('e-2', 'bob', 'solo');
        $other->jury->recuse('gala', 'e-1', 'jo');
        $other->stage->draw('gala', 'seed', 0);

        $kept = $site->enter('e-3', 'cleo', 'solo');
        $site->registry->forget('gala', 'bob');
        $connection->commit();

        self::assertSame('waitlisted', $kept->value);
        $show = $other->show();
        self::assertSame(['e-1' => 'registered', 'e-3' => 'registered'], $other->statuses());
        self::assertSame(['seed', ['e-1' => ['jo']], ['ada']], [$show->seed, $show->recusals, $show->registrations->entry('e-1')->contestants]);
    }

    public function testADeadlockIsUndoneWhole(): void
    {
        $site = $this->site();
        $site->open();

        $connection = $this->connection();

        try {
            $site->shows->change('gala', static function (Show $show) use ($connection): Show {
                static::deadlock($connection);

                return $show;
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertSame(0, $connection->getTransactionNestingLevel());
        }

        $connection->beginTransaction();

        try {
            Atomic::run($connection, static function () use ($connection): void {
                static::deadlock($connection);
            });
            self::fail('The server refuses.');
        } catch (DeadlockException) {
            self::assertTrue($connection->isRollbackOnly());
            $connection->rollBack();
        }

        $site->enter('e-1');
        self::assertSame(2, Rows::integer($connection->fetchOne('SELECT revision FROM '.ContestRecord::TABLE)));
    }

    /**
     * Sends the requests at the same instant, each from a process of its own, and gives their answers in order of name.
     *
     * @param list<string> $requests
     *
     * @return list<string>
     */
    private function race(string $what, array $requests): array
    {
        $start = (string) (microtime(true) + 1.0);
        $running = [];

        foreach ($requests as $request) {
            $process = new Process([\PHP_BINARY, __DIR__.'/request.php', $what, $request, $start], env: ['REQUEST_DATABASE_URL' => $this->url]);
            $process->start();
            $running[] = $process;
        }

        $answers = [];

        foreach ($running as $process) {
            $process->wait();
            $answers[] = trim($process->getOutput().$process->getErrorOutput());
        }

        sort($answers);

        return $answers;
    }

    #[Override]
    protected function other(): Site
    {
        return new Site($this->second ??= ServerDatabase::open($this->url));
    }

    #[Override]
    protected function connection(): Connection
    {
        return $this->connection ?? self::fail('The server is connected in setUp().');
    }
}
