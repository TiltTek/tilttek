<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Insert;

#[CoversClass(Insert::class)]
final class InsertTest extends TestCase
{
    public function testAnInsertKeepsItsParts(): void
    {
        $insert = new Insert('the-pass', 'Who sold the pass?', 'You sold it.', ['Summary', 'Note']);

        self::assertSame('the-pass', $insert->source);
        self::assertSame('Who sold the pass?', $insert->title);
        self::assertSame('You sold it.', $insert->text);
        self::assertSame(['Summary', 'Note'], $insert->teamNotes);
        self::assertEquals(new Insert('the-pass', 'Who sold the pass?', 'You sold it.'), $insert->withoutTeamNotes());
    }

    public function testTheBoundsAreAccepted(): void
    {
        $insert = new Insert('a', 'T', str_repeat('é', Insert::MAX_TEXT), array_fill(0, Insert::MAX_NOTES, str_repeat('é', Insert::MAX_TEXT)));

        self::assertCount(Insert::MAX_NOTES, $insert->teamNotes);
    }

    /**
     * @return iterable<string, array{string, string, ?string, list<string>, string}>
     */
    public static function refusals(): iterable
    {
        yield 'source' => ['-x', 'T', null, [], 'The source of an insert'];
        yield 'title' => ['a', "T\nU", null, [], 'The title of an insert'];
        yield 'blank text' => ['a', 'T', ' ', [], 'The text of an insert is 1 to 100000 characters'];
        yield 'long text' => ['a', 'T', str_repeat('a', Insert::MAX_TEXT + 1), [], 'The text of an insert'];
        yield 'blank note' => ['a', 'T', null, ['ok', ''], 'A team note of an insert is 1 to 100000 characters'];
        yield 'long note' => ['a', 'T', null, [str_repeat('a', Insert::MAX_TEXT + 1)], 'A team note of an insert'];
        yield 'too many notes' => ['a', 'T', null, array_fill(0, Insert::MAX_NOTES + 1, 'n'), 'An insert holds 10 team notes at most.'];
    }

    /**
     * @param list<string> $notes
     */
    #[DataProvider('refusals')]
    public function testAnInsertOutOfItsShapeIsRefused(string $source, string $title, ?string $text, array $notes, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Insert($source, $title, $text, $notes);
    }
}
