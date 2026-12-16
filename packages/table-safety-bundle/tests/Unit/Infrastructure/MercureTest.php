<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use InvalidArgumentException;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\ProtocolVersion;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafetyBundle\Application\NoTableAccess;
use Tilttek\TableSafetyBundle\Application\SignalTopics;
use Tilttek\TableSafetyBundle\Infrastructure\Mercure\MercureSignalObserver;
use Tilttek\TableSafetyBundle\Infrastructure\Mercure\SignalSubscriptions;
use Tilttek\TableSafetyBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\TableSafetyBundle\Tests\Unit\Fixture\RecordingTokenFactory;

#[CoversClass(SignalTopics::class)]
#[CoversClass(MercureSignalObserver::class)]
#[CoversClass(SignalSubscriptions::class)]
#[CoversClass(NoTableAccess::class)]
final class MercureTest extends TestCase
{
    /** 2026-11-12 20:00:00 UTC, the start of the period 5 981 712 of 300 seconds. */
    private const string NOW = '2026-11-12 20:00:00 UTC';

    private const string TOPIC = 'urn:tilttek:table-safety:table%3A7/5981712';

    private const string GAME_MASTER = 'urn:tilttek:table-safety:table%3A7/game-master/5981712';

    public function testEachTableHasTwoTopicsPerPeriod(): void
    {
        $topics = new SignalTopics();
        $table = ResourceReference::of('table', '7/b');
        $at = new DateTimeImmutable(self::NOW);

        self::assertSame('urn:tilttek:table-safety:table%3A7%2Fb/5981712', $topics->topic($table, Audience::Table, $at));
        self::assertSame('urn:tilttek:table-safety:table%3A7%2Fb/game-master/5981712', $topics->topic($table, Audience::GameMaster, $at));
        self::assertSame('urn:tilttek:table-safety:table%3A7%2Fb/5981712', $topics->topic($table, Audience::Table, $at->modify('+299 seconds')));
        self::assertSame('urn:tilttek:table-safety:table%3A7%2Fb/5981713', $topics->topic($table, Audience::Table, $at->modify('+300 seconds')));
        self::assertSame(['urn:tilttek:table-safety:table%3A7%2Fb/5981712'], $topics->readBy($table, false, $at));
        self::assertSame(['urn:tilttek:table-safety:table%3A7%2Fb/5981712', 'urn:tilttek:table-safety:table%3A7%2Fb/game-master/5981712'], $topics->readBy($table, true, $at));
        self::assertSame('urn:x:table%3A7%2Fb/29908560', new SignalTopics('urn:x:', 60)->topic($table, Audience::Table, $at));
    }

    public function testATopicExpiresAtTheEndOfItsPeriod(): void
    {
        $topics = new SignalTopics();
        $at = new DateTimeImmutable(self::NOW);

        self::assertEquals($at->modify('+300 seconds'), $topics->expiresAt($at));
        self::assertEquals($at->modify('+300 seconds'), $topics->expiresAt($at->modify('+299 seconds')));
        self::assertEquals($at->modify('+600 seconds'), $topics->expiresAt($at->modify('+300 seconds')));
        self::assertEquals($at->modify('+60 seconds'), new SignalTopics(lifetime: 60)->expiresAt($at->modify('+1 second')));
        self::assertEquals($at->modify('+1 second'), new SignalTopics(lifetime: 1)->expiresAt($at));
    }

    public function testASubscriptionLastsAtLeastASecond(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A subscription lasts at least 1 second, not 0.');

        new SignalTopics(lifetime: 0);
    }

    public function testASignalIsPushedToItsAudiencesTopicOfThePeriod(): void
    {
        $hub = new RecordingHub();
        $observer = new MercureSignalObserver($hub, new SignalTopics(), new MockClock(self::NOW));
        $table = $this->signal(Audience::Table);
        $discreet = $this->signal(Audience::GameMaster);

        $observer->raised($table);
        $observer->acknowledged($discreet);

        self::assertCount(2, $hub->updates);
        self::assertSame([self::TOPIC], $hub->updates[0]->getTopics());
        self::assertTrue($hub->updates[0]->isPrivate());
        self::assertSame(json_encode($table->toArray(), \JSON_THROW_ON_ERROR), $hub->updates[0]->getData());
        self::assertSame([self::GAME_MASTER], $hub->updates[1]->getTopics());
        self::assertStringNotContainsString('member', $hub->updates[0]->getData());
    }

    public function testAGameMasterWhoLostTheirRoleReceivesNothingAfterTheirPeriod(): void
    {
        $clock = new MockClock(self::NOW);
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $request = Request::create('https://hub.test/table');
        $subscriptions = new SignalSubscriptions(new SignalTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)), new RequestStack([$request]));
        $subscriptions->subscribe(ResourceReference::of('table', '7'), true);

        $granted = explode(' ', (string) $this->cookie($request)->getValue());

        $clock->sleep(300);
        new MercureSignalObserver($hub, new SignalTopics(), $clock)->raised($this->signal(Audience::GameMaster));

        self::assertContains(self::GAME_MASTER, $granted);
        self::assertSame(['urn:tilttek:table-safety:table%3A7/game-master/5981713'], $hub->updates[0]->getTopics());
        self::assertNotContains($hub->updates[0]->getTopics()[0], $granted);
    }

    public function testAHubThatCannotBeReachedIsLogged(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string|Stringable, array<array-key, mixed>}> */
            public array $logs = [];

            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                $this->logs[] = [$level, $message, $context];
            }
        };
        $signal = $this->signal(Audience::Table);
        $clock = new MockClock(self::NOW);

        new MercureSignalObserver(new RecordingHub(failing: true), new SignalTopics(), $clock, $logger)->raised($signal);
        new MercureSignalObserver(new RecordingHub(failing: true), new SignalTopics(), $clock)->raised($signal);

        self::assertCount(1, $logger->logs);
        self::assertSame('warning', $logger->logs[0][0]);
        self::assertSame($signal->id, $logger->logs[0][2]['id']);
        self::assertSame('table:7', $logger->logs[0][2]['table']);
        self::assertSame('The hub is down.', $logger->logs[0][2]['message']);
    }

    public function testAViewerSubscribesToTheTopicsTheyRead(): void
    {
        $table = ResourceReference::of('table', '7');
        $clock = new MockClock(self::NOW);

        self::assertNull(new SignalSubscriptions(new SignalTopics(), $clock)->subscribe($table, true));
        self::assertSame(
            'https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981712',
            new SignalSubscriptions(new SignalTopics(), $clock, new RecordingHub())->subscribe($table, false),
        );
        self::assertSame(
            'https://hub.test/.well-known/mercure?a=1&topic=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981712&topic=urn%3Atilttek%3Atable-safety%3Atable%253A7%2Fgame-master%2F5981712',
            new SignalSubscriptions(new SignalTopics(), $clock, new RecordingHub('https://hub.test/.well-known/mercure?a=1', ProtocolVersion::Legacy))->subscribe($table, true),
        );
    }

    public function testTheCookieIsGivenTheTopicsOfThePeriodAndExpiresWithIt(): void
    {
        $factory = new RecordingTokenFactory();
        $hub = new RecordingHub(factory: $factory);
        $request = Request::create('https://hub.test/table');
        $clock = new MockClock('2026-11-12 20:01:40 UTC');
        $subscriptions = new SignalSubscriptions(new SignalTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)), new RequestStack([$request]));

        $subscriptions->subscribe(ResourceReference::of('table', '7'), true);

        $cookie = $this->cookie($request);
        self::assertSame(self::TOPIC.' '.self::GAME_MASTER, $cookie->getValue());
        self::assertEquals(new DateTimeImmutable('2026-11-12 20:05:00 UTC'), $factory->claims['exp']);
        self::assertSame(new DateTimeImmutable('2026-11-12 20:05:00 UTC')->getTimestamp(), $cookie->getExpiresTime());
        self::assertSame(200, $subscriptions->renewIn());
    }

    public function testTheCookieNeedsBothTheAuthorizationAndARequest(): void
    {
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $table = ResourceReference::of('table', '7');
        $clock = new MockClock(self::NOW);
        $url = 'https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981712';

        self::assertSame($url, new SignalSubscriptions(new SignalTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)))->subscribe($table, false));
        self::assertSame($url, new SignalSubscriptions(new SignalTopics(), $clock, $hub, null, new RequestStack([Request::create('https://hub.test/table')]))->subscribe($table, false));
        self::assertSame($url, new SignalSubscriptions(new SignalTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)), new RequestStack())->subscribe($table, false));
    }

    public function testNobodyTakesPartWithoutTheApplicationsAccess(): void
    {
        $access = new NoTableAccess();

        self::assertNull($access->participant(ResourceReference::of('table', '7')));
        self::assertFalse($access->isGameMaster(ResourceReference::of('table', '7')));
    }

    private function cookie(Request $request): Cookie
    {
        $cookies = $request->attributes->get('_mercure_authorization_cookies');
        self::assertIsArray($cookies);
        $cookie = array_first($cookies);
        self::assertInstanceOf(Cookie::class, $cookie);

        return $cookie;
    }

    private function signal(Audience $audience): Signal
    {
        return new Signal(Signal::newId(), ResourceReference::of('table', '7'), SignalKind::XCard, $audience, new DateTimeImmutable(self::NOW));
    }
}
