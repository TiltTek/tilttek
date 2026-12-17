<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Contract\Appendix;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Insert;
use Tilttek\LarpCharacters\Sheet;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(Batch::class)]
#[CoversClass(Sheet::class)]
#[CoversClass(HtmlSheets::class)]
final class BatchAppendicesTest extends TestCase
{
    /**
     * @param list<Insert> $inserts
     */
    private function appendix(array $inserts): Appendix
    {
        return new readonly class($inserts) implements Appendix {
            /**
             * @param list<Insert> $inserts
             */
            public function __construct(private array $inserts)
            {
            }

            public function inserts(Character $character, Copy $copy): array
            {
                return array_map(static fn (Insert $insert): Insert => new Insert($insert->source, $insert->title.' — '.$character->id, $insert->text, $insert->teamNotes), $this->inserts);
            }
        };
    }

    private function aldric(): Character
    {
        return Passes::template()->character('aldric', 'Aldric')->with('faction', 'North')->with('hit-points', 3);
    }

    public function testTheInsertsFollowTheSheetInTheOrderOfTheAppendices(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Team, $this->aldric())->withAppendices(
            $this->appendix([new Insert('a', 'First', 'One', ['Secret'])]),
            $this->appendix([new Insert('b', 'Second'), new Insert('c', 'Third')]),
        );

        self::assertEquals([
            new Insert('a', 'First — aldric', 'One', ['Secret']),
            new Insert('b', 'Second — aldric'),
            new Insert('c', 'Third — aldric'),
        ], $batch->sheets()[0]->inserts);
        self::assertSame([], Batch::of(Passes::template(), Copy::Team, $this->aldric())->sheets()[0]->inserts);
    }

    public function testThePlayersCopyNeverPrintsTheTeamsNotes(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Player, $this->aldric())->withAppendices($this->appendix([new Insert('a', 'First', 'One', ['Secret'])]));

        self::assertEquals([new Insert('a', 'First — aldric', 'One')], $batch->sheets()[0]->inserts);
        self::assertStringNotContainsString('Secret', new HtmlSheets()->render($batch));
    }

    public function testTheInsertsArePrintedEscaped(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Team, $this->aldric())->withAppendices($this->appendix([
            new Insert('a', 'The <pass>', "You & him.\n\nThen.", ['<b>Sold</b>', "One\ntwo"]),
            new Insert('b', 'Unwritten'),
        ]));

        self::assertStringEndsWith(
            '<section class="larp-sheet__insert" data-source="a"><h2>The &lt;pass&gt; — aldric</h2><p>You &amp; him.</p><p>Then.</p>'
            .'<aside class="larp-sheet__note"><p>&lt;b&gt;Sold&lt;/b&gt;</p></aside><aside class="larp-sheet__note"><p>One<br>two</p></aside></section>'
            .'<section class="larp-sheet__insert" data-source="b"><h2>Unwritten — aldric</h2></section></section>',
            new HtmlSheets()->render($batch),
        );
        self::assertStringContainsString('.larp-sheet__note {', HtmlSheets::css());
        self::assertStringContainsString('.larp-sheet__insert h2 { break-after: avoid; }', HtmlSheets::css());
    }

    public function testTheBoundsOfTheAppendicesAreKept(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Team, $this->aldric());
        $inserts = array_map(static fn (int $index): Insert => new Insert('i'.$index, 'T'), range(1, Batch::MAX_INSERTS));

        self::assertCount(Batch::MAX_INSERTS, $batch->withAppendices(...array_fill(0, Batch::MAX_APPENDICES - 1, $this->appendix([])), ...[$this->appendix($inserts)])->sheets()[0]->inserts);
    }

    public function testTooManyAppendicesAreRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A batch takes 20 appendices at most.');

        Batch::of(Passes::template(), Copy::Team)->withAppendices(...array_fill(0, Batch::MAX_APPENDICES + 1, $this->appendix([])));
    }

    public function testTooManyInsertsAreRefused(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Team, $this->aldric())->withAppendices(
            $this->appendix(array_map(static fn (int $index): Insert => new Insert('i'.$index, 'T'), range(1, Batch::MAX_INSERTS))),
            $this->appendix([new Insert('extra', 'T')]),
        );

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('The appendices add 200 inserts at most to the sheet of "aldric".');

        $batch->sheets();
    }
}
