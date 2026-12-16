<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Unit\Infrastructure;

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
use Tilttek\EscapeRoomBundle\Application\EscapeRoomTopics;
use Tilttek\EscapeRoomBundle\Infrastructure\Mercure\MercureScreenPublisher;
use Tilttek\EscapeRoomBundle\Infrastructure\Mercure\ScreenSubscriptions;
use Tilttek\EscapeRoomBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\EscapeRoomBundle\Tests\Unit\Fixture\RecordingTokenFactory;

#[CoversClass(MercureScreenPublisher::class)]
#[CoversClass(ScreenSubscriptions::class)]
final class MercureTest extends TestCase
{
    public function testAMoveIsAPrivateUpdateThatNamesTheMoveOnly(): void
    {
        $hub = new RecordingHub();
        $clock = new MockClock('@1000');
        $publisher = new MercureScreenPublisher($hub, new EscapeRoomTopics(), $clock);
        $publisher->moved('g-1', 'hint');

        $clock->sleep(200);
        $publisher->moved('g-1', 'pause');

        self::assertCount(2, $hub->updates);
        self::assertSame(['tilttek-escape-room/games/g-1/3'], $hub->updates[0]->getTopics());
        self::assertSame(['tilttek-escape-room/games/g-1/4'], $hub->updates[1]->getTopics());
        self::assertSame('{"move":"hint"}', $hub->updates[0]->getData());
        self::assertTrue($hub->updates[0]->isPrivate());
    }

    public function testAHubThatCannotBeReachedIsLogged(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string, array<array-key, mixed>}> */
            public array $logs = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->logs[] = [$level, (string) $message, $context];
            }
        };
        new MercureScreenPublisher(new RecordingHub(failing: true), new EscapeRoomTopics(), new MockClock(), $logger)->moved('g-1', 'pause');
        new MercureScreenPublisher(new RecordingHub(failing: true), new EscapeRoomTopics(), new MockClock())->moved('g-1', 'pause');

        self::assertCount(1, $logger->logs);
        self::assertSame('warning', $logger->logs[0][0]);
        self::assertSame('The move {move} of the game "{game}" could not be pushed to Mercure: {message}', $logger->logs[0][1]);
        self::assertSame(['move' => 'pause', 'game' => 'g-1', 'message' => 'The hub is down.'], \array_slice($logger->logs[0][2], 0, 3));
    }

    public function testASubscriptionNamesTheTopicOfTheGame(): void
    {
        $clock = new MockClock('@1000');

        self::assertSame('https://hub.test/.well-known/mercure?match=tilttek-escape-room%2Fgames%2Fg-1%2F3', new ScreenSubscriptions(new EscapeRoomTopics(), $clock, new RecordingHub())->subscribe('g-1'));
        self::assertSame('https://hub.test/mercure?x=1&topic=tilttek-escape-room%2Fgames%2Fg-1%2F3', new ScreenSubscriptions(new EscapeRoomTopics(), $clock, new RecordingHub('https://hub.test/mercure?x=1', ProtocolVersion::Legacy))->subscribe('g-1'));
        self::assertNull(new ScreenSubscriptions(new EscapeRoomTopics(), $clock)->subscribe('g-1'));
    }

    public function testASubscriptionIsRenewedAtTheEndOfItsPeriod(): void
    {
        $clock = new MockClock('@1000');
        $subscriptions = new ScreenSubscriptions(new EscapeRoomTopics(), $clock, new RecordingHub());

        self::assertSame(200, $subscriptions->renewIn());
        $clock->sleep(199);
        self::assertSame(1, $subscriptions->renewIn());
        $clock->sleep(1);
        self::assertSame(300, $subscriptions->renewIn());
    }

    public function testTheViewerIsGivenTheCookieOfTheTopicOnly(): void
    {
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $request = Request::create('https://hub.test/escape-room/screen/g-1');
        new ScreenSubscriptions(new EscapeRoomTopics(), new MockClock('@1000'), $hub, new Authorization(new HubRegistry($hub)), new RequestStack([$request]))->subscribe('g-1');

        $cookies = $request->attributes->get('_mercure_authorization_cookies');
        self::assertIsArray($cookies);
        $cookie = array_first($cookies);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('tilttek-escape-room/games/g-1/3 exp=1200', $cookie->getValue());
    }

    public function testTheCookieNeedsBothTheAuthorizationAndARequest(): void
    {
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $url = 'https://hub.test/.well-known/mercure?match=tilttek-escape-room%2Fgames%2Fg-1%2F3';
        $clock = new MockClock('@1000');

        self::assertSame($url, new ScreenSubscriptions(new EscapeRoomTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)))->subscribe('g-1'));
        self::assertSame($url, new ScreenSubscriptions(new EscapeRoomTopics(), $clock, $hub, null, new RequestStack([Request::create('https://example.test/')]))->subscribe('g-1'));
        self::assertSame($url, new ScreenSubscriptions(new EscapeRoomTopics(), $clock, $hub, new Authorization(new HubRegistry($hub)), new RequestStack())->subscribe('g-1'));
    }
}
