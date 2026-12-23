<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use Phil\Listings\ResponseId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;

#[CoversClass(ApplicationMessage::class)]
#[CoversClass(InMemoryApplicationMessages::class)]
#[UsesClass(InvalidPost::class)]
final class ApplicationMessageTest extends TestCase
{
    public function testAMessageIsKeptTrimmed(): void
    {
        self::assertSame("Hello!\nI played Fate twice.", ApplicationMessage::of("  Hello!\nI played Fate twice.\n ")->text);
    }

    public function testAMessageRunsToAThousandCharacters(): void
    {
        self::assertSame(str_repeat('é', 1_000), ApplicationMessage::of(str_repeat('é', 1_000))->text);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidMessages(): iterable
    {
        yield 'empty' => ['', 'An application message has 1 to 1000 characters.'];
        yield 'blank' => [" \n\t", 'An application message has 1 to 1000 characters.'];
        yield 'too long' => [str_repeat('é', 1_001), 'An application message has 1 to 1000 characters.'];
        yield 'not UTF-8' => ["caf\xE9", 'An application message is UTF-8 text.'];
    }

    #[DataProvider('invalidMessages')]
    public function testAnInvalidMessageIsRefused(string $text, string $message): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains($message);

        ApplicationMessage::of($text);
    }

    public function testTheMessagesAreKeptByResponse(): void
    {
        $messages = new InMemoryApplicationMessages();
        $hello = ApplicationMessage::of('Hello');

        $messages->save(ResponseId::of('R-1'), $hello);

        self::assertSame($hello, $messages->get(ResponseId::of('R-1')));
        self::assertNull($messages->get(ResponseId::of('R-2')));
    }
}
