<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;
use Tilttek\LarpCharacters\Words;

#[CoversClass(HtmlSheets::class)]
#[CoversClass(Words::class)]
final class HtmlSheetsTest extends TestCase
{
    public function testASheetIsEscapedAndKeepsItsParagraphs(): void
    {
        $character = Passes::template()->character('aldric', 'Aldric <the Grey>', 'Marie "M"')
            ->with('faction', 'North')
            ->with('hit-points', 3)
            ->with('killable', true)
            ->with('background', "Born & raised\r\nin the passes.\n \nThen <exile>.\n\n")
            ->with('skills', ['Herbalism', 'Sword'])
            ->with('contacts', ["O'Neil"]);

        self::assertSame(
            '<section class="larp-sheet" data-character="aldric"><h1 class="larp-sheet__name">Aldric &lt;the Grey&gt;</h1>'
            .'<p class="larp-sheet__player">Player: Marie &quot;M&quot;</p>'
            .'<section class="larp-sheet__section" data-section="identity"><h2>Identity</h2><dl>'
            .'<dt>Faction</dt><dd>North</dd><dt>Hit points</dt><dd>3</dd><dt>May be killed</dt><dd>Yes</dd></dl></section>'
            .'<section class="larp-sheet__section" data-section="story"><h2>Story</h2><dl>'
            .'<dt>Background</dt><dd><p>Born &amp; raised<br>in the passes.</p><p>Then &lt;exile&gt;.</p></dd>'
            .'<dt>Skills</dt><dd><ul><li>Herbalism</li><li>Sword</li></ul></dd>'
            .'<dt>Contacts</dt><dd><ul><li>O&apos;Neil</li></ul></dd></dl></section></section>',
            new HtmlSheets()->render(Batch::of(Passes::template(), Copy::Player, $character)),
        );
    }

    public function testTheWordsAreTheGames(): void
    {
        $template = Passes::template();
        $north = $template->character('a', 'A')->with('faction', 'North')->with('hit-points', 1)->with('killable', false);
        $none = $template->character('b', 'B');
        $html = new HtmlSheets(new Words('Oui', 'Non', 'Joueur', 'Autres'))->render(
            Batch::of($template, Copy::Team, $north, $none)->groupedBy('faction')->withIncomplete()->withBlanks()->sortedBy(Order::Name),
        );

        self::assertStringStartsWith('<h1 class="larp-batch__cover">North</h1><section class="larp-sheet" data-character="a">', $html);
        self::assertStringContainsString('<dt>May be killed</dt><dd>Non</dd>', $html);
        self::assertStringContainsString('</section><h1 class="larp-batch__cover">Autres</h1><section class="larp-sheet" data-character="b">', $html);
        self::assertStringContainsString('<dt>Title</dt><dd class="larp-sheet__blank"></dd>', $html);
        self::assertStringContainsString('data-section="team"', $html);
        self::assertStringNotContainsString('larp-sheet__player', $html);

        $player = new HtmlSheets(new Words(player: 'Joueur'))->render(Batch::of($template, Copy::Player, $north->withPlayer('Marie')->with('killable', true)));
        self::assertStringContainsString('<p class="larp-sheet__player">Joueur: Marie</p>', $player);
        self::assertStringContainsString('<dd>Yes</dd>', $player);
        self::assertStringNotContainsString('larp-batch__cover', $player);
        self::assertStringContainsString('<dd>No</dd>', new HtmlSheets()->render(Batch::of($template, Copy::Player, $north)));
        self::assertStringContainsString('<h1 class="larp-batch__cover">Others</h1>', new HtmlSheets()->render(Batch::of($template, Copy::Player, $none)->withIncomplete()->groupedBy('faction')));
    }

    public function testAnEmptyBatchIsAnEmptyFragment(): void
    {
        self::assertSame('', new HtmlSheets()->render(Batch::of(Passes::template(), Copy::Player)));
    }

    public function testTheStyleSheetStartsAPagePerSheet(): void
    {
        self::assertStringContainsString('.larp-batch__cover, .larp-sheet { break-before: page; }', HtmlSheets::css());
        self::assertStringContainsString('.larp-sheet__section { break-inside: avoid; }', HtmlSheets::css());
    }
}
