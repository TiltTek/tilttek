<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\GmTips\Advisor;
use Tilttek\GmTips\BuiltInTips;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;
use Tilttek\GmTips\Source;
use Tilttek\GmTips\Tag;
use Tilttek\GmTips\Tip;

#[CoversClass(BuiltInTips::class)]
final class BuiltInTipsTest extends TestCase
{
    public function testBothLanguagesHoldTheSameTipsWithTheSameTagsMomentsAndSources(): void
    {
        $english = BuiltInTips::english()->all();
        $french = BuiltInTips::french()->all();

        self::assertCount(17, $english);
        self::assertSame(array_map($this->shape(...), $english), array_map($this->shape(...), $french));

        foreach ($english as $place => $tip) {
            self::assertNotSame($tip->title, $french[$place]->title, $tip->id);
            self::assertNotSame($tip->advice, $french[$place]->advice, $tip->id);
        }
    }

    public function testEveryBuiltInTagAnswersAtLeastOneTip(): void
    {
        $tags = Tag::all();
        sort($tags);

        self::assertSame($tags, BuiltInTips::english()->tags());
    }

    /**
     * The situations, moments and sources, with their links, of each built-in tip, as the documentation lists them: a change to the book
     * shows here.
     */
    public function testEachBuiltInTipAnswersItsSituationsAtItsMoments(): void
    {
        $catalogue = [];

        foreach (BuiltInTips::english()->all() as $tip) {
            $catalogue[$tip->id] = [
                implode(' ', $tip->tags),
                implode(' ', array_map(static fn (Moment $moment): string => $moment->value, $tip->moments)),
                implode(' ; ', array_map(static fn (Source $source): string => $source->author.', '.$source->title.' <'.$source->url.'>', $tip->sources)),
            ];
        }

        self::assertSame([
            'ask-the-quiet-player' => ['quiet-player', 'opening play', ''],
            'hook-for-the-quiet-player' => ['quiet-player', 'preparation', ''],
            'pass-the-spotlight' => ['dominant-player', 'play', ''],
            'end-the-decided-fight' => ['dragging-fight', 'play', ''],
            'change-the-stakes' => ['dragging-fight low-energy', 'play', ''],
            'prepare-situations' => ['off-script', 'preparation play', "Justin Alexander, Don't Prep Plots (The Alexandrian) <https://thealexandrian.net/wordpress/4147/roleplaying-games/dont-prep-plots>"],
            'yes-with-a-cost' => ['off-script', 'play', ''],
            'let-the-dice-answer' => ['off-script short-on-prep', 'play', 'Tana Pigeon, Mythic Game Master Emulator <https://wordmillgames.com/page/mythic-gme.html>'],
            'three-clues' => ['stalled-investigation', 'preparation play', 'Justin Alexander, The Three Clue Rule (The Alexandrian) <https://thealexandrian.net/wordpress/1118/roleplaying-games/three-clue-rule>'],
            'take-a-break' => ['low-energy', 'play', ''],
            'rule-now-check-later' => ['rules-dispute', 'play', ''],
            'cut-to-the-scene-that-matters' => ['running-late', 'play closing', ''],
            'one-rule-at-a-time' => ['new-player', 'opening play', ''],
            'pause-and-check-in' => ['discomfort', '', 'John Stavropoulos, X-Card <https://docs.google.com/document/d/1SB0jsx34bWHZWbnNIVVuMjhDkrdFGo1_hSC2BWPlI3A/edit> ; Kienna Shaw and Lauren Bryant-Monk, TTRPG Safety Toolkit <https://ttrpgsafetytoolkit.com/>'],
            'plan-for-absences' => ['missing-player', 'preparation opening', ''],
            'prepare-less-but-right' => ['short-on-prep', 'preparation', 'Michael E. Shea, Return of the Lazy Dungeon Master <https://slyflourish.com/returnofthelazydm/>'],
            'ask-for-highlights' => ['wrap-up', 'closing afterwards', ''],
        ], $catalogue);
    }

    public function testATipThatDrawsOnAWorkCitesIt(): void
    {
        $tip = BuiltInTips::english()->get('three-clues');

        self::assertSame([Tag::STALLED_INVESTIGATION], $tip->tags);
        self::assertSame([Moment::Preparation, Moment::Play], $tip->moments);
        self::assertCount(1, $tip->sources);
        self::assertSame(['The Three Clue Rule (The Alexandrian)', 'Justin Alexander', 'https://thealexandrian.net/wordpress/1118/roleplaying-games/three-clue-rule'], [$tip->sources[0]->title, $tip->sources[0]->author, $tip->sources[0]->url]);
        self::assertSame('Plant three clues for each conclusion', $tip->title);
        self::assertSame('Trois indices par conclusion', BuiltInTips::french()->get('three-clues')->title);
        self::assertSame([], BuiltInTips::english()->get('pause-and-check-in')->moments);
        self::assertCount(2, BuiltInTips::english()->get('pause-and-check-in')->sources);
        self::assertSame([], BuiltInTips::english()->get('take-a-break')->sources);
    }

    public function testTheBuiltInTipsAnswerAFightThatDrags(): void
    {
        $advice = new Advisor(BuiltInTips::english())->advise(Situation::at(Moment::Play, Tag::DRAGGING_FIGHT, Tag::LOW_ENERGY));

        self::assertSame('change-the-stakes', $advice[0]->tip->id);
        self::assertCount(3, $advice);
    }

    #[TestWith(['fr', 'Trois indices par conclusion'])]
    #[TestWith(['FR', 'Trois indices par conclusion'])]
    #[TestWith(['fr_CA', 'Trois indices par conclusion'])]
    #[TestWith(['fr-BE', 'Trois indices par conclusion'])]
    #[TestWith(['en', 'Plant three clues for each conclusion'])]
    #[TestWith(['fry', 'Plant three clues for each conclusion'])]
    #[TestWith(['en_FR', 'Plant three clues for each conclusion'])]
    #[TestWith(['', 'Plant three clues for each conclusion'])]
    public function testTheLocaleChoosesTheLanguage(string $locale, string $title): void
    {
        self::assertSame($title, BuiltInTips::forLocale($locale)->get('three-clues')->title);
    }

    /**
     * @return array{string, list<string>, list<Moment>, list<array{string, string, ?string}>}
     */
    private function shape(Tip $tip): array
    {
        return [$tip->id, $tip->tags, $tip->moments, array_map(static fn (Source $source): array => [$source->title, $source->author, $source->url], $tip->sources)];
    }
}
