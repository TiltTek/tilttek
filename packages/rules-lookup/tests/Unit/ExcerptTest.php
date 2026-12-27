<?php

declare(strict_types=1);

namespace Tilttek\RulesLookup\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\RulesLookup\Exception\InvalidQuery;
use Tilttek\RulesLookup\Excerpt;
use Tilttek\RulesLookup\ExcerptPart;

#[CoversClass(Excerpt::class)]
#[CoversClass(ExcerptPart::class)]
final class ExcerptTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>, ?string, int, string}>
     */
    public static function excerpts(): iterable
    {
        $text = 'one two three four five six seven eight nine ten';

        yield 'a text without words' => ['', ['one'], null, 20, ''];
        yield 'a text short enough' => ['one two', ['two'], null, 20, 'one [two]'];
        yield 'as long as the excerpt' => [$text, ['ten'], null, 48, 'one two three four five six seven eight nine [ten]'];
        yield 'one character more' => [$text, ['one'], null, 47, '[one] two three four five six seven eight nine…'];
        yield 'no word found' => [$text, ['zero'], null, 20, 'one two three four…'];
        yield 'a third before the word' => [$text, ['five'], null, 21, '…four [five] six seven…'];
        yield 'at the end' => [$text, ['ten'], null, 21, '…seven eight nine [ten]'];
        yield 'an end that falls on a space' => [$text, ['one'], null, 23, '[one] two three four five…'];
        yield 'an end that falls after a space' => [$text, ['one'], null, 24, '[one] two three four five…'];
        yield 'a start that falls on a word' => [$text, ['five'], null, 33, '…three four [five] six seven eight…'];
        yield 'around the longest word' => ['the wall and the tower and the cover of the archer', ['the', 'cover'], null, 20, '…[the] [cover] of [the]…'];
        yield 'around the first of two' => [$text, ['seven', 'three'], null, 20, '…two [three] four…'];
        yield 'the start of a word' => [$text, [], 'sev', 20, '…six [seven] eight…'];
        yield 'a start shorter than a word' => [$text, ['three'], 'ei', 48, 'one two [three] four five six seven [eight] nine ten'];
        yield 'a word as typed is longer than its start' => ['seventy years and then some more, at seven', ['seven'], 'seven', 20, '[seventy] years and…'];
        yield 'on one line' => ["\n one\r\n\ttwo\u{00A0} \n", ['two'], null, 20, 'one [two]'];
        yield 'accents and case' => ["L'ÉPÉE e\u{0301}pe\u{0301}e ﬁne", ['epee', 'fine'], null, 20, "L'[ÉPÉE] [e\u{0301}pe\u{0301}e] [ﬁne]"];
        yield 'markup is text' => ['<b>cover</b> & "more"', ['cover'], null, 30, '<b>[cover]</b> & "more"'];
        yield 'accented text is cut in characters' => ['éé éé éé éé éé éé éé abri éé éé éé éé', ['abri'], null, 20, '…éé éé [abri] éé éé éé…'];
        yield 'a text without spaces' => [str_repeat('é', 30), ['x'], null, 20, str_repeat('é', 20).'…'];
        yield 'a long word is shown whole' => ['aa bb cc dd ee ff electromagnetique gg hh ii', ['electromagnetique'], null, 20, '…ff [electromagnetique]…'];
        yield 'a long word before' => ['aa '.str_repeat('x', 14).' cover bb cc dd ee ff', ['cover'], null, 20, '…[cover] bb cc dd…'];
        yield 'a long word joined before' => ['aa '.str_repeat('x', 14).'-cover bb cc dd ee ff', ['cover'], null, 20, '…xxxxx-[cover] bb cc dd…'];
        yield 'a word longer than the excerpt' => ['aa bb x'.str_repeat('y', 29).' cc dd ee ff', [], 'xy', 20, '…[x'.str_repeat('y', 19).']…'];
        yield 'no word found after punctuation' => ['— — — — — — — one two three four', ['zero'], null, 20, '— — — — — — — one…'];
        yield 'at the end of an accented text' => ['éé éé éé éé éé éé éé éé éé abri', ['abri'], null, 20, '…éé éé éé éé éé [abri]'];
        yield 'a word after a long accented one' => ['un deux ééééééééé trois quatre cinq six', ['eeeeeeeee'], null, 20, '…deux [ééééééééé]…'];
        yield 'letters of several bytes are not longer' => ['ωωω one two three four five six cover seven', ['ωωω', 'cover'], null, 20, '…five six [cover] seven'];
        yield 'nor in the start of a word' => ['ωωω one two three four five six cover seven', ['cover'], 'ωωω', 20, '…five six [cover] seven'];
    }

    /**
     * @param list<string> $words
     */
    #[DataProvider('excerpts')]
    public function testATextIsCutAroundTheWordFound(string $text, array $words, ?string $start, int $length, string $expected): void
    {
        $parts = new Excerpt($words, $start)->of($text, $length);

        self::assertSame($expected, implode('', array_map(static fn (ExcerptPart $part): string => $part->marked ? '['.$part->text.']' : $part->text, $parts)));
        self::assertNotContains('', array_map(static fn (ExcerptPart $part): string => $part->text, $parts));
    }

    public function testTheLengthIsBounded(): void
    {
        $text = str_repeat('word ', 400);

        self::assertSame(1_000, mb_strlen(new Excerpt()->of($text, 1_000)[0]->text));
        self::assertSame('word word word word…', new Excerpt()->of($text, 20)[0]->text);

        foreach ([19, 1_001] as $length) {
            try {
                new Excerpt()->of($text, $length);
                self::fail('Refused.');
            } catch (InvalidQuery $refusal) {
                self::assertSame(\sprintf('An excerpt holds 20 to 1000 characters, not %d.', $length), $refusal->getMessage());
            }
        }
    }
}
