<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;

#[CoversClass(PathSourceUrls::class)]
final class PathSourceUrlsTest extends TestCase
{
    public function testTheAddressesOfTheSources(): void
    {
        $urls = new PathSourceUrls();

        self::assertSame('https://cdn.example/a b.ogg', $urls->url('https://cdn.example/a b.ogg'));
        self::assertSame('/media/roar.ogg', $urls->url('/media/roar.ogg'));
        self::assertSame('/sounds/roar.ogg', $urls->url('roar.ogg'));
        self::assertSame('/sounds/forest/crow%20at%20dawn.ogg', $urls->url('forest/crow at dawn.ogg'));
        self::assertSame('/sounds/evil.example/x.ogg', $urls->url('//evil.example/x.ogg'));
        self::assertSame('/sounds/http%3A//host/x.ogg', $urls->url('http://host/x.ogg'));
        self::assertSame('/sounds/javascript%3Aalert%281%29', $urls->url('javascript:alert(1)'));
        self::assertSame('/sounds/%3Fq%3D1%23f', $urls->url('?q=1#f'));
    }

    public function testTheBaseEndsWithOneSlash(): void
    {
        self::assertSame('/audio/roar.ogg', new PathSourceUrls('/audio')->url('roar.ogg'));
        self::assertSame('/audio/roar.ogg', new PathSourceUrls('/audio//')->url('roar.ogg'));
        self::assertSame('https://cdn.example/sfx/roar.ogg', new PathSourceUrls('https://cdn.example/sfx/')->url('roar.ogg'));
        self::assertSame('/roar.ogg', new PathSourceUrls('/')->url('roar.ogg'));
    }
}
