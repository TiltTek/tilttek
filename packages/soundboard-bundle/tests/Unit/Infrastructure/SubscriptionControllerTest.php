<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubRegistry;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Infrastructure\Http\SubscriptionController;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingPublisher;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingTokenFactory;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Seats;

#[CoversClass(SubscriptionController::class)]
final class SubscriptionControllerTest extends TestCase
{
    public function testAListenerStillSeatedIsGivenANewCookie(): void
    {
        $request = $this->request();
        $response = $this->controller($request, new Seats([Boards::TABLE => Boards::LISTENER]))(Boards::TABLE);

        self::assertSame('{"hub":"https:\/\/hub.test\/.well-known\/mercure?match=urn%3Atilttek%3Asoundboard%3Atable%253A7"}', $response->getContent());
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $cookies = $request->attributes->get('_mercure_authorization_cookies');
        self::assertIsArray($cookies);
        $cookie = array_first($cookies);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('urn:tilttek:soundboard:table%3A7', $cookie->getValue());
    }

    public function testAListenerRemovedFromTheTableIsGivenNone(): void
    {
        $request = $this->request();
        $controller = $this->controller($request, new Seats([]));

        try {
            $controller(Boards::TABLE);
            self::fail('A listener without a seat renewed their subscription.');
        } catch (AccessDeniedHttpException) {
            self::assertFalse($request->attributes->has('_mercure_authorization_cookies'));
        }
    }

    private function request(): Request
    {
        return Request::create('https://play.hub.test/soundboard/table:7/subscription');
    }

    private function controller(Request $request, Seats $seats): SubscriptionController
    {
        $hub = new RecordingHub(factory: new RecordingTokenFactory());

        return new SubscriptionController(
            new SoundboardRemote(new ConfiguredSoundboards([Boards::TABLE => Boards::table()]), $seats, new RecordingPublisher(), new PathSourceUrls()),
            new SoundboardSubscriptions(new SoundboardTopics(), $hub, new Authorization(new HubRegistry($hub), 3600), new RequestStack([$request])),
        );
    }
}
