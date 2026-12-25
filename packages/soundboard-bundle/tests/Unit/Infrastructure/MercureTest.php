<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Infrastructure;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\Exception\ExceptionInterface;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\ProtocolVersion;
use Tilttek\Soundboard\Channel;
use Tilttek\Soundboard\Effect;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\PlayerCue;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\MercureCuePublisher;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingLogger;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingTokenFactory;

#[CoversClass(MercureCuePublisher::class)]
#[CoversClass(SoundboardSubscriptions::class)]
final class MercureTest extends TestCase
{
    public function testACueIsPushedToThePrivateTopicOfItsTable(): void
    {
        $hub = new RecordingHub();
        new MercureCuePublisher($hub, new SoundboardTopics())->publish($this->table(), PlayerCue::stop(Channel::Music));

        self::assertCount(1, $hub->updates);
        self::assertSame(['urn:tilttek:soundboard:table%3A7'], $hub->updates[0]->getTopics());
        self::assertSame('{"action":"stop","channel":"music","key":""}', $hub->updates[0]->getData());
        self::assertTrue($hub->updates[0]->isPrivate());
    }

    public function testTheCueIsWrittenAsTheBrowserReadsIt(): void
    {
        $hub = new RecordingHub();
        $cue = PlayerCue::effect('roar', new Effect('roar', 'Dragon roars', 'effects/roar.ogg', 3_000, 9_000, emoji: '🐉'), new PathSourceUrls());
        new MercureCuePublisher($hub, new SoundboardTopics())->publish($this->table(), $cue);

        self::assertSame('{"action":"effect","channel":"effects","key":"roar","name":"Dragon roars","emoji":"🐉","sound":{"url":"/sounds/effects/roar.ogg","volume":100}}', $hub->updates[0]->getData());
    }

    public function testAHubThatCannotBeReachedIsLogged(): void
    {
        $logger = new RecordingLogger();
        new MercureCuePublisher(new RecordingHub(failing: true), new SoundboardTopics(), $logger)->publish($this->table(), PlayerCue::stop(null));

        self::assertCount(1, $logger->records);
        self::assertSame(LogLevel::WARNING, $logger->records[0][0]);
        self::assertSame('The stop cue of the soundboard of "table:7" could not be pushed to Mercure: The hub is down.', $logger->records[0][1]);

        new MercureCuePublisher(new RecordingHub(failing: true), new SoundboardTopics())->publish($this->table(), PlayerCue::stop(null));
        new MercureCuePublisher(null, new SoundboardTopics(), $logger)->publish($this->table(), PlayerCue::stop(null));
        self::assertCount(1, $logger->records);
    }

    public function testASeatedListenerIsGivenTheTopicOfTheTableOnly(): void
    {
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $request = Request::create('https://play.hub.test/soundboard/table:7');
        $subscriptions = new SoundboardSubscriptions(new SoundboardTopics(), $hub, new Authorization(new HubRegistry($hub), 3600), new RequestStack([$request]));

        self::assertSame('https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Asoundboard%3Atable%253A7', $subscriptions->subscribe($this->seat()));
        $cookies = $request->attributes->get('_mercure_authorization_cookies');
        self::assertIsArray($cookies);
        $cookie = array_first($cookies);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('urn:tilttek:soundboard:table%3A7', $cookie->getValue());
    }

    public function testTheLegacyProtocolAQueryInTheHubsAddressAndNoRequestOrHub(): void
    {
        $legacy = new SoundboardSubscriptions(new SoundboardTopics('t/'), new RecordingHub('https://hub.test/.well-known/mercure?app=1', ProtocolVersion::Legacy));
        self::assertSame('https://hub.test/.well-known/mercure?app=1&topic=t%2Ftable%253A7', $legacy->subscribe($this->seat()));

        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        self::assertNotNull(new SoundboardSubscriptions(new SoundboardTopics(), $hub, new Authorization(new HubRegistry($hub)), new RequestStack())->subscribe($this->seat()));
        self::assertNull(new SoundboardSubscriptions(new SoundboardTopics())->subscribe($this->seat()));
    }

    #[DataProvider('hubsWithoutACookie')]
    public function testAHubTheCookieCannotBeMadeForLeavesThePlayerWithoutItsLiveSound(HubInterface $hub, string $page, string $reason): void
    {
        $logger = new RecordingLogger();
        $request = Request::create($page);
        $authorization = new Authorization(new HubRegistry($hub), 3600);

        self::assertNull(new SoundboardSubscriptions(new SoundboardTopics(), $hub, $authorization, new RequestStack([$request]), logger: $logger)->subscribe($this->seat()));
        self::assertFalse($request->attributes->has('_mercure_authorization_cookies'));
        self::assertCount(1, $logger->records);
        self::assertSame(LogLevel::ERROR, $logger->records[0][0]);
        self::assertSame('The soundboard of "table:7" is not live on "'.$request->getHost().'", the authorization cookie of the Mercure hub cannot be made: '.$reason.' The hub needs a public URL on the domain of the page and a secret or a token factory.', $logger->records[0][1]);
        self::assertInstanceOf(ExceptionInterface::class, $logger->records[0][2]['exception'] ?? null);

        self::assertNull(new SoundboardSubscriptions(new SoundboardTopics(), $hub, $authorization, new RequestStack([$request]))->subscribe($this->seat()));
    }

    /**
     * @return iterable<string, array{HubInterface, string, string}>
     */
    public static function hubsWithoutACookie(): iterable
    {
        $factory = new RecordingTokenFactory();

        yield 'localhost and 127.0.0.1' => [new RecordingHub('http://localhost:3000/.well-known/mercure', factory: $factory), 'http://127.0.0.1:8000/soundboard/table:7', 'Unable to create authorization cookie for a hub on the different second-level domain "localhost".'];
        yield 'another domain' => [new RecordingHub('https://example.com/.well-known/mercure', factory: $factory), 'https://play.hub.test/soundboard/table:7', 'Unable to create authorization cookie for a hub on the different second-level domain "example.com".'];
        yield 'no token factory' => [new RecordingHub(), 'https://play.hub.test/soundboard/table:7', 'The default hub does not contain a token factory.'];
        yield 'a secure cookie over HTTP' => [new Hub('http://localhost:3000/.well-known/mercure', new StaticTokenProvider('token'), $factory), 'http://localhost:8000/soundboard/table:7', 'The "__Secure-mercure_access_token" cookie name requires a hub public URL served over HTTPS; configure a prefix-less cookie name on the hub for plain-HTTP development.'];
    }

    private function table(): ResourceReference
    {
        return ResourceReference::fromString(Boards::TABLE);
    }

    private function seat(): Seat
    {
        $soundboard = new ConfiguredSoundboards([Boards::TABLE => Boards::table()])->forTable(Boards::TABLE);
        self::assertNotNull($soundboard);

        return new Seat($this->table(), Boards::GAME_MASTER, $soundboard);
    }
}
