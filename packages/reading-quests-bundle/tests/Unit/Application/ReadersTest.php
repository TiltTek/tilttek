<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Application;

use Phil\Resource\InvalidResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuestsBundle\Application\Readers;

#[CoversClass(Readers::class)]
final class ReadersTest extends TestCase
{
    public function testAReaderIsAResourceReference(): void
    {
        self::assertSame('member:44', Readers::reference('member:44'));
        self::assertSame('user:a:b', Readers::reference('user:a:b'));
    }

    public function testAnythingElseIsRefusedWithItsCause(): void
    {
        try {
            Readers::reference('44');
            self::fail('The reader is refused.');
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertSame('The reader "44" is not a resource reference such as "member:44".', $invalidReadingQuest->getMessage());
            self::assertInstanceOf(InvalidResource::class, $invalidReadingQuest->getPrevious());
        }
    }

    public function testAReaderIsAtMostOneHundredAndTwentyEightBytes(): void
    {
        $longest = 'member:'.str_repeat('4', 121);
        self::assertSame($longest, Readers::reference($longest));

        $this->expectExceptionObject(InvalidReadingQuest::because('A reader is at most 128 bytes long.'));
        Readers::reference($longest.'4');
    }
}
