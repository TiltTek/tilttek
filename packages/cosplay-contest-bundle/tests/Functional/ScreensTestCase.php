<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Tests\Functional\App\TestKernel;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Access;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Listener;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

/**
 * The contest "gala", run by Tess, with an entry of Ada and Bob and one of Cleo, judged by Jo, Kim and Lou; the contest
 * "draft" is not published.
 */
abstract class ScreensTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();

        $manager = $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager');
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $shows = $this->service(ShowStore::class);
        $shows->create(new Show(Registrations::of(Site::contest()), Site::timetable(), true));
        $shows->create(new Show(Registrations::of(Site::contest('draft')), Site::timetable()));
        $this->enter('e-1', 'ada', 'bob');
        $this->enter('e-2', 'cleo');

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $this->service(JuryRoom::class)->seat('gala', '42', $judge, true);
        }

        $this->service(Listener::class)->told = [];
    }

    protected function enter(string $id, string $member, string ...$others): void
    {
        $this->service(Registry::class)->register('gala', Site::entry($id, people: [$member, ...array_values($others)]), $member);
    }

    protected function as(?string $member): void
    {
        $this->service(Access::class)->member = $member;
    }

    protected function at(string $moment): void
    {
        $this->service(MockClock::class, 'clock')->modify($moment.' UTC');
    }

    protected function judging(): void
    {
        $this->at('2026-06-02 11:00:00');
    }

    protected function show(string $contest = 'gala'): Show
    {
        return $this->service(ShowStore::class)->get($contest);
    }

    protected function kept(string $entry = 'e-1'): Entry
    {
        return $this->show()->registrations->entry($entry);
    }

    /**
     * Opens a page, which answers 200, and gives the words of its `main`.
     */
    protected function open(string $path): string
    {
        $this->client->request('GET', '/contests'.$path);
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * @param array<mixed> $fields
     */
    protected function answer(string $path, string $method = 'GET', array $fields = []): int
    {
        $this->client->request($method, '/contests'.$path, $fields);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * The token of the forms of one button, for the session of the client.
     */
    protected function token(): string
    {
        $member = $this->service(Access::class)->member;
        $this->as('tess');
        $this->open('/contest/gala/order');
        $token = (string) $this->client->getCrawler()->filter('input[name="_token"]')->attr('value');
        $this->as($member);

        return $token;
    }

    /**
     * Sends a form of one button and gives what the page then says of it.
     *
     * @param array<string, mixed> $fields
     */
    protected function send(string $path, array $fields = []): string
    {
        self::assertSame(303, $this->answer($path, 'POST', $fields + ['_token' => $this->token()]));
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        return $this->main();
    }

    /**
     * Presses the button of a page, follows it and gives the words of the page it goes to.
     *
     * @param array<string, mixed> $fields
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
     * Sends a form that is refused, and gives the words of the page.
     *
     * @param array<string, mixed> $fields
     */
    protected function refused(string $button, array $fields = []): string
    {
        $this->client->submitForm($button, $fields);
        self::assertResponseStatusCodeSame(422);

        return $this->main();
    }

    /**
     * The words of the page's `main`, its spaces made one.
     */
    protected function main(): string
    {
        return str_replace(["\u{202F}", "\u{A0}"], ' ', $this->client->getCrawler()->filter('main')->text());
    }

    protected function html(): string
    {
        return (string) $this->client->getResponse()->getContent();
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
