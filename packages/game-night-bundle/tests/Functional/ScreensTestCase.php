<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Range;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Tests\Functional\App\TestKernel;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Access;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Club;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Listener;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Members;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Shelves;

/**
 * An application with three games, on 15 March 2027 at 1 p.m. in Toronto: `hal` and `ivy` plan nights, `max` manages them
 * all.
 */
abstract class ScreensTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected KernelBrowser $client;

    protected GameNights $nights;

    protected Catalog $catalog;

    private string $zone = 'UTC';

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

        $this->zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');
        self::mockTime('2027-03-15 17:00:00 UTC');
        $this->client = self::createClient();
        $this->client->disableReboot();

        $manager = $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager');
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $this->catalog = $this->service(Catalog::class);
        $this->catalog->add('azul', new Details('Azul', players: new Range(2, 4), playtime: new Range(30, 45)));
        $this->catalog->add('chess', new Details('Chess <b>', players: new Range(2, 2)));
        $this->catalog->add('old', new Details('Old game', players: new Range(2, 4)));
        $this->catalog->hide('old');

        $this->nights = $this->service(GameNights::class);
        $access = $this->service(Access::class);
        [$access->planners, $access->managers] = [['hal', 'ivy'], ['max']];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        date_default_timezone_set($this->zone);
    }

    /**
     * A night `hal` hosts on 20 March from 7 to 10 p.m., its first table with the seats given, published, with the members
     * signed up in their order, a "+" after those who bring a guest.
     *
     * @param list<string> $members
     */
    protected function night(string $id = 'one', array $members = [], int $seats = 4, string $at = '2027-03-20 19:00', bool $published = true, string $host = 'hal'): GameNight
    {
        $startsAt = new DateTimeImmutable($at);
        $this->nights->plan($id, $startsAt, $startsAt->modify('+3 hours'), 'club', $host, [new Table('first', $seats, 'azul')]);

        if ($published) {
            $this->nights->publish($id);
        }

        foreach ($members as $member) {
            $this->nights->register($id, rtrim($member, '+'), str_ends_with($member, '+'));
        }

        return $this->nights->get($id);
    }

    /**
     * Makes it that time in Toronto.
     */
    protected function at(string $time): void
    {
        self::mockTime(new DateTimeImmutable($time));
    }

    protected function as(?string $member): void
    {
        $this->service(Access::class)->member = $member;
    }

    protected function members(): Members
    {
        return $this->service(Members::class);
    }

    protected function club(): Club
    {
        return $this->service(Club::class);
    }

    protected function shelves(): Shelves
    {
        return $this->service(Shelves::class);
    }

    /**
     * A listener of the application, told of what the nights dispatch.
     */
    protected function listener(): Listener
    {
        return $this->service(Listener::class);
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
        $this->client->request('GET', '/nights'.$path);
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    protected function answer(string $path, string $method = 'GET'): int
    {
        $this->client->request($method, '/nights'.$path);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * Presses the button of a page, follows it and gives the words of the page it goes to.
     *
     * @param array<string, string> $fields
     */
    protected function press(string $button, array $fields = []): string
    {
        $this->client->submitForm($button, $fields);
        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * The words of the page's `main`, its spaces made one.
     */
    protected function main(): string
    {
        return str_replace(["\u{202F}", "\u{A0}"], ' ', $this->client->getCrawler()->filter('main')->text());
    }

    /**
     * A valid token of the forms of one button, for the session of the client.
     */
    protected function token(): string
    {
        $member = $this->service(Access::class)->member;
        $this->night('for-the-token', at: '2027-03-15 14:00');
        $this->as('tess');
        $this->client->request('GET', '/nights/night/for-the-token');
        $token = (string) $this->client->getCrawler()->filter('input[name="_token"]')->first()->attr('value');
        $this->nights->cancel('for-the-token');
        $this->as($member);

        return $token;
    }

    /**
     * @return list<string>
     */
    protected function values(Crawler $crawler, string $selector, string $attribute): array
    {
        return $crawler->filter($selector)->each(static fn (Crawler $node): string => (string) $node->attr($attribute));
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
