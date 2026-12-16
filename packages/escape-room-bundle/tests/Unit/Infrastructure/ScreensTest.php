<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\EscapeRoomBundle\Infrastructure\Http\Screens;

#[CoversClass(Screens::class)]
final class ScreensTest extends TestCase
{
    public function testANegotiatedAnswerVariesOnAcceptAndStaysPrivate(): void
    {
        $response = new Response();
        $response->setPublic();
        $response->setVary('Cookie');

        Screens::negotiated($response);

        self::assertSame(['Cookie', 'Accept'], $response->getVary());
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
    }

    public function testAPrivateAnswerIsNeverStoredNorShared(): void
    {
        $response = new Response();
        $response->setPublic();

        self::assertSame($response, Screens::private($response));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
        self::assertSame([], $response->getVary());
    }
}
