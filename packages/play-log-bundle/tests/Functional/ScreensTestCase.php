<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Tests\Functional\App\TestKernel;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Access;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Players;

/**
 * An application with two games, a club of `ada`, `bob` and `eve`, on 15 March 2027.
 */
abstract class ScreensTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected KernelBrowser $client;

    protected PlayLog $log;

    protected Catalog $catalog;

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

        self::mockTime('2027-03-15 17:00:00 UTC');
        $this->client = self::createClient();
        $this->client->disableReboot();

        $manager = $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager');
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $this->catalog = $this->service(Catalog::class);
        $this->catalog->add('azul', new Details('Azul'));
        $this->catalog->add('chess', new Details('Chess <b>'));

        $this->log = $this->service(PlayLog::class);

        foreach (['ada', 'bob', 'eve'] as $member) {
            $this->service(Access::class)->groups[$member] = ['club' => 'The Club'];
        }

        $this->players()->names['eve'] = 'Eve';
    }

    /**
     * A play `ada` logged, with herself, the members given and a guest.
     *
     * @param list<string> $with
     */
    protected function play(string $id = 'one', array $with = ['bob'], ?string $group = null, string $by = 'ada', string $game = 'azul', ?string $at = '2027-03-10 20:00:00 UTC'): Play
    {
        return $this->log->record(new Play($id, $game, $by, [new Seat($by, 40, true), ...array_map(static fn (string $member): Seat => new Seat($member, 30), $with), new Seat(null, 20)], Result::Competitive, null === $at ? null : new DateTimeImmutable($at), 45, $group, 'At the club'));
    }

    protected function as(?string $member): void
    {
        $this->service(Access::class)->member = $member;
    }

    protected function players(): Players
    {
        return $this->service(Players::class);
    }

    protected function connection(): Connection
    {
        return $this->service(Connection::class, 'doctrine.dbal.default_connection');
    }

    /**
     * Opens a page, which answers 200, and gives the words of its `main`.
     */
    protected function open(string $path): string
    {
        $this->client->request('GET', '/plays'.$path);
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    protected function answer(string $path, string $method = 'GET'): int
    {
        $this->client->request($method, '/plays'.$path);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * The words of the page's `main`, its spaces made one.
     */
    protected function main(): string
    {
        return str_replace(["\u{202F}", "\u{A0}"], ' ', $this->client->getCrawler()->filter('main')->text());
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
