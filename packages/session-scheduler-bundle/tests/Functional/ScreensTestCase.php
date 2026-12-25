<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\Recurrence\RecurrenceRule;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Tests\Functional\App\TestKernel;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Access;

/**
 * An application with a series of `gm` played by `ada` and `bob`, every Friday at 19:00 in Toronto, its first three
 * sessions planned; `sub` runs none yet.
 */
abstract class ScreensTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected SessionScheduler $scheduler;

    /** @var list<Session> */
    protected array $planned;

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (null === TestKernel::kit()) {
            self::markTestSkipped('The PHIL UX kit is not beside the monorepo, nor among the requirements.');
        }

        $this->client = self::createClient();
        $this->client->disableReboot();

        $manager = $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager');
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());

        $this->scheduler = $this->service(SessionScheduler::class);
        $this->series('friday');
        $this->planned = $this->scheduler->plan('friday', new DateTimeImmutable('2027-03-20'), 'gm');
    }

    /**
     * @param list<string> $players
     */
    protected function series(string $id, string $gameMaster = 'gm', array $players = ['ada', 'bob'], string $campaign = 'crypt', int $quorum = 2, string $rule = 'FREQ=WEEKLY', string $start = '2027-03-05 19:00'): Series
    {
        return $this->scheduler->createSeries(new Series($id, $campaign, $gameMaster, new DateTimeImmutable($start, new DateTimeZone('America/Toronto')), RecurrenceRule::parse($rule), $players, 180, $quorum, 24, 24));
    }

    protected function as(?string $member): void
    {
        $this->service(Access::class)->member = $member;
    }

    protected function at(string $moment): void
    {
        $this->service(MockClock::class, 'clock')->modify('@'.new DateTimeImmutable($moment)->getTimestamp());
    }

    protected function connection(): Connection
    {
        return $this->service(Connection::class, 'doctrine.dbal.default_connection');
    }

    /**
     * The words of the page's `main`, its spaces made one.
     */
    protected function main(): string
    {
        return $this->client->getCrawler()->filter('main')->text();
    }

    /**
     * A valid token of the forms of one button, for the session of the client.
     */
    protected function token(): string
    {
        $this->client->request('GET', '/sessions/calendar');

        return (string) $this->client->getCrawler()->filter('input[name="_token"]')->first()->attr('value');
    }

    protected function session(string $id): Session
    {
        return $this->scheduler->session($id);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $class, ?string $id = null): object
    {
        $service = self::getContainer()->get($id ?? $class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
