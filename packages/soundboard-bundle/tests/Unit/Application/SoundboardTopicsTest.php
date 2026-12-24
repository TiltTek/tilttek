<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Application;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SoundboardBundle\Application\NoTableAccess;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;

#[CoversClass(SoundboardTopics::class)]
#[CoversClass(NoTableAccess::class)]
final class SoundboardTopicsTest extends TestCase
{
    public function testTheTopicOfATable(): void
    {
        self::assertSame('urn:tilttek:soundboard:table%3A7', new SoundboardTopics()->topic(ResourceReference::fromString('table:7')));
        self::assertSame('https://example.com/sound/table%3Aa%2Fb%20c', new SoundboardTopics('https://example.com/sound/')->topic(ResourceReference::of('table', 'a/b c')));
    }

    public function testNobodyListensByDefault(): void
    {
        self::assertNull(new NoTableAccess()->listener(ResourceReference::fromString('table:7')));
    }
}
