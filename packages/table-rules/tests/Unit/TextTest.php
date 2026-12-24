<?php

declare(strict_types=1);

namespace Tilttek\TableRules\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Internal\Text;

#[CoversClass(Text::class)]
final class TextTest extends TestCase
{
    public function testAMillionLinesAreRefusedWithoutBeingCut(): void
    {
        $text = str_repeat("a\n", 1_000_000);
        memory_reset_peak_usage();
        $before = memory_get_usage();

        try {
            Text::block($text, 10_000, 100, 'the text of a rule');
            self::fail('A text of a million lines is taken.');
        } catch (InvalidRules $invalidRules) {
            self::assertSame('The text of a rule is 100 lines at most.', $invalidRules->getMessage());
        }

        self::assertLessThan(10_000_000, memory_get_peak_usage() - $before);
    }

    public function testBlankLinesAroundTheTextAreFree(): void
    {
        $blank = str_repeat(" \n", 1_000);

        self::assertSame("  a\n\nb", Text::block($blank."  a \n\t\nb\n".$blank, 10, 3, 'the text'));

        $this->expectExceptionObject(InvalidRules::because('The text is 2 lines at most.'));

        Text::block($blank."  a \n\t\nb\n".$blank, 10, 2, 'the text');
    }

    /**
     * The same text, or the same refusal, as cutting it into all its lines.
     */
    public function testABlockIsReadAsWhenItIsCutWhole(): void
    {
        $random = new Randomizer(new Mt19937(5));

        for ($i = 0; $i < 3_000; ++$i) {
            $text = $random->getBytesFromString("ab \t\r\n\n\n", $random->getInt(1, 20));
            $whole = trim(implode("\n", array_map(rtrim(...), explode("\n", str_replace(["\r\n", "\r"], "\n", $text)))), "\n");
            $expected = match (true) {
                substr_count($whole, "\n") >= 3 => 'The text is 3 lines at most.',
                '' === $whole => 'The text is empty.',
                \strlen($whole) > 6 => 'The text is 6 characters at most.',
                default => $whole,
            };

            try {
                $read = Text::block($text, 6, 3, 'the text');
            } catch (InvalidRules $invalidRules) {
                $read = $invalidRules->getMessage();
            }

            self::assertSame($expected, $read, (string) json_encode($text));
        }
    }
}
