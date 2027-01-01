<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badges;
use Tilttek\Badges\ScanCodes;
use Tilttek\BadgesBundle\Infrastructure\Console\ScanUrlCommand;
use Tilttek\BadgesBundle\Infrastructure\DependencyInjection\BadgesServices;
use Tilttek\BadgesBundle\Infrastructure\Http\ScanController;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanAttempts;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanLinks;
use Tilttek\BadgesBundle\Tests\Functional\App\Recorder;
use Tilttek\BadgesBundle\Tests\Functional\App\TestKernel;
use Twig\Environment;

/**
 * The code of a badge scanned in an application, by a member and by a visitor, in and out of its dates.
 */
#[CoversClass(ScanController::class)]
#[CoversClass(ScanDesk::class)]
#[CoversClass(ScanAttempts::class)]
#[CoversClass(ScanLinks::class)]
#[CoversClass(ScanUrlCommand::class)]
#[CoversClass(BadgesServices::class)]
final class ScanCodesTest extends WebTestCase
{
    private KernelBrowser $client;

    private string $url;

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        $this->client = self::createClient(['environment' => TestKernel::SCAN]);
        $this->client->disableReboot();

        $entityManager = $this->service('doctrine.orm.entity_manager', EntityManagerInterface::class);

        foreach (new SchemaTool($entityManager)->getSchemaFromMetadata([])->toSql($entityManager->getConnection()->getDatabasePlatform()) as $sql) {
            $entityManager->getConnection()->executeStatement($sql);
        }

        $this->url = '/badges/scan/'.$this->service(ScanCodes::class, ScanCodes::class)->of('met-2026');
    }

    public function testAMemberReceivesTheBadgeOnce(): void
    {
        $this->signIn('1');
        $crawler = $this->client->request('GET', $this->url);

        $this->assertClosed(Response::HTTP_OK);
        self::assertSame('A badge for you', $crawler->filter('h1')->text());
        self::assertSame('A badge for you', $crawler->filter('title')->text());
        self::assertSame('Met in <person>', $crawler->filter('.tilttek-badges-scan__name')->text());
        self::assertSame('At the festival', $crawler->filter('.tilttek-badges-scan__description')->text());
        self::assertSame('/met.png', $crawler->filter('img')->attr('src'));
        self::assertStringNotContainsString('Sign in', $crawler->filter('main')->text());
        self::assertSame([], $this->awards('1'), 'Opening the page gives nothing.');

        $this->client->submit($crawler->selectButton('Receive this badge')->form());
        $this->assertClosed(Response::HTTP_SEE_OTHER);
        self::assertResponseRedirects($this->url);
        $held = $this->client->followRedirect();
        self::assertSame('You have this badge', $held->filter('h1')->text());
        self::assertCount(0, $held->filter('form'));

        $this->client->submit($crawler->selectButton('Receive this badge')->form());
        self::assertResponseRedirects($this->url);
        self::assertSame(['met-2026'], $this->awards('1'));
        self::assertSame(['awarded met-2026 member:1'], $this->service(Recorder::class, Recorder::class)->events);
    }

    public function testAVisitorReceivesTheBadgeOnceTheyHaveAnAccount(): void
    {
        $crawler = $this->client->request('GET', $this->url);
        self::assertStringContainsString('Sign in or create your account', $crawler->filter('main')->text());
        $this->client->submit($crawler->selectButton('Receive this badge')->form());

        $this->assertClosed(Response::HTTP_SEE_OTHER);
        self::assertResponseRedirects('/sign-in');

        // The account is confirmed two days later: the code was scanned in time.
        $this->service('clock', MockClock::class)->modify('+2 days');
        $session = $this->client->getRequest()->getSession();
        $desk = $this->service(ScanDesk::class, ScanDesk::class);

        self::assertTrue($desk->claim($session, ResourceReference::of('member', '2'))?->first);
        self::assertSame(['met-2026'], $this->awards('2'));
        self::assertSame(['awarded met-2026 member:2'], $this->service(Recorder::class, Recorder::class)->events);
        self::assertNull($desk->claim($session, ResourceReference::of('member', '3')), 'The next account of the same browser gets nothing.');
    }

    public function testEveryCodeThatGivesNothingHasTheSameAnswer(): void
    {
        $this->signIn('1');
        $this->client->request('GET', '/badges/scan/unknown');
        $this->assertClosed(Response::HTTP_NOT_FOUND);
        $unknown = $this->client->getResponse();

        $this->service('clock', MockClock::class)->modify('+2 days');
        $this->client->request('GET', $this->url);
        $this->assertClosed(Response::HTTP_NOT_FOUND);

        self::assertSame($unknown->getContent(), $this->client->getResponse()->getContent());
        self::assertStringContainsString('This code gives no badge', (string) $unknown->getContent());
        self::assertStringNotContainsString('Met', (string) $unknown->getContent());
    }

    public function testACodeThatClosedSinceThePageWasOpenedGivesNothing(): void
    {
        $crawler = $this->client->request('GET', $this->url);
        $this->service('clock', MockClock::class)->modify('+2 days');

        $this->client->submit($crawler->selectButton('Receive this badge')->form());
        $this->assertClosed(Response::HTTP_NOT_FOUND);
        self::assertFalse($this->client->getRequest()->getSession()->has(ScanDesk::SESSION_KEY));

        $this->signIn('1');
        $this->client->submit($crawler->selectButton('Receive this badge')->form());
        $this->assertClosed(Response::HTTP_NOT_FOUND);
        self::assertSame([], $this->awards('1'));
    }

    public function testTooManyCodesThatGiveNothingAreStopped(): void
    {
        $crawler = $this->client->request('GET', $this->url);
        $this->client->request('GET', '/badges/scan/one');
        $this->client->request('GET', $this->url);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/badges/scan/two');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->request('GET', $this->url);
        $this->assertClosed(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSelectorTextSame('h1', 'Too many tries');
        self::assertGreaterThanOrEqual(1, (int) $this->client->getResponse()->headers->get('Retry-After'));
        $this->client->submit($crawler->selectButton('Receive this badge')->form());
        $this->assertClosed(Response::HTTP_TOO_MANY_REQUESTS);

        // A member behind the same address has their own count.
        $this->signIn('1');
        $this->client->request('GET', $this->url);
        self::assertResponseIsSuccessful();
    }

    public function testARoomThatScansTheGoodCodeIsNotStopped(): void
    {
        for ($scan = 0; $scan < 4; ++$scan) {
            $this->client->request('GET', $this->url);
            self::assertResponseIsSuccessful();
        }
    }

    public function testAFormFromElsewhereIsRefused(): void
    {
        $this->signIn('1');
        $this->client->request('POST', $this->url, ['_token' => 'forged']);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertSame([], $this->awards('1'));
    }

    public function testTheScreenSpeaksFrench(): void
    {
        $this->service('translator', LocaleAwareInterface::class)->setLocale('fr');
        $screen = $this->service('twig', Environment::class)->render('@TilttekBadges/scan.html.twig', ['layout' => 'base.html.twig', 'state' => 'nothing']);

        self::assertStringContainsString('<h1>Ce code ne donne aucun badge</h1>', $screen);
    }

    public function testTheAddressIsPrintedForTheQrCode(): void
    {
        self::assertSame('http://localhost'.$this->url, $this->service(ScanLinks::class, ScanLinks::class)->url('met-2026'));
        self::assertSame('http://localhost'.$this->url, $this->service('twig', Environment::class)->createTemplate("{{ tilttek_badges_scan_url('met-2026') }}")->render());

        $tester = new CommandTester(new Application(self::$kernel ?? throw new LogicException())->find('tilttek:badges:scan-url'));
        self::assertSame(0, $tester->execute(['badge' => 'met-2026']));
        self::assertSame('http://localhost'.$this->url, trim($tester->getDisplay()));
        self::assertSame(1, $tester->execute(['badge' => 'organiser']));
        self::assertStringContainsString('has no scan code', $tester->getDisplay());
    }

    private function signIn(string $member): void
    {
        $this->client->setServerParameter('HTTP_X_MEMBER', $member);
    }

    private function assertClosed(int $status): void
    {
        self::assertResponseStatusCodeSame($status);
        $headers = $this->client->getResponse()->headers;
        self::assertTrue($headers->hasCacheControlDirective('no-store'));
        self::assertTrue($headers->hasCacheControlDirective('private'));
        self::assertSame('noindex', $headers->get('X-Robots-Tag'));
        self::assertSame('same-origin', $headers->get('Referrer-Policy'));
    }

    /**
     * @return list<string>
     */
    private function awards(string $member): array
    {
        return array_map(static fn (Award $award): string => $award->badge, $this->service(Badges::class, Badges::class)->awards(ResourceReference::of('member', $member)));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    private function service(string $id, string $type): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
