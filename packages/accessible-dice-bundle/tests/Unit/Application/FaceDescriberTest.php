<?php

declare(strict_types=1);

namespace Tilttek\AccessibleDiceBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\AccessibleDiceBundle\Application\FaceDescriber;
use Tilttek\AccessibleDiceBundle\Application\FaceDescription;
use Tilttek\AccessibleDiceBundle\Application\Words;
use Tilttek\AccessibleDiceBundle\Tests\Unit\Fixture\Dice;
use Tilttek\Dice\Custom\CustomDice;
use Tilttek\Dice\Custom\DieDefinition;
use Tilttek\Dice\Custom\Face;
use Tilttek\Dice\Exception\CannotRoll;

#[CoversClass(FaceDescriber::class)]
#[CoversClass(FaceDescription::class)]
#[CoversClass(Words::class)]
final class FaceDescriberTest extends TestCase
{
    public function testEachFaceIsDescribedByItsLabelItsShapeAndItsValue(): void
    {
        $describer = new FaceDescriber(Dice::customDice());

        self::assertEquals([
            new FaceDescription('heads', 'Heads', 'Heads: a circle, worth 1', 1, 'circle'),
            new FaceDescription('tails', 'Tails', 'Tails: a square, worth 0', 0, 'square'),
        ], $describer->describe('coin'));
        self::assertEquals([
            new FaceDescription('ruby', 'gem.ruby', 'gem.ruby: a diamond', null, 'diamond', '#aa0000'),
            new FaceDescription('pearl', 'Pearl', 'Pearl', image: 'pearl.svg'),
            new FaceDescription('void', 'Void', 'Void'),
        ], $describer->describe('gem'));
        self::assertSame(['coin' => ['heads' => 'Heads', 'tails' => 'Tails'], 'gem' => ['ruby' => 'gem.ruby', 'pearl' => 'Pearl', 'void' => 'Void']], $describer->labels());
    }

    public function testTheWordsAndTheLabelsAreTranslated(): void
    {
        $describer = new FaceDescriber(Dice::customDice(), new Words(Dice::translator()));

        self::assertSame(['Pile : un cercle, vaut 1', 'Face : un carré, vaut 0'], array_map(static fn (FaceDescription $face): string => $face->description, $describer->describe('coin')));
        self::assertSame('Rubis : un losange', $describer->describe('gem')[0]->description);
        self::assertSame('Ruby: a diamond', $describer->describe('gem', 'en')[0]->description);
        self::assertSame('Ruby', $describer->labels('en')['gem']['ruby']);
        self::assertSame('Pile', $describer->labels()['coin']['heads']);
    }

    public function testTheTextsARollMayGiveAreThoseTheTranslatorChanges(): void
    {
        $describer = new FaceDescriber(Dice::customDice(), new Words(Dice::translator()));

        self::assertEqualsCanonicalizing(['Heads' => 'Pile', 'Tails' => 'Face', 'gem.ruby' => 'Rubis', 'coin' => 'pièce'], $describer->texts(['coin', 'sword']));
        self::assertSame(['gem.ruby' => 'Ruby'], $describer->texts(['coin'], 'en'));
        self::assertSame([], new FaceDescriber(Dice::customDice())->texts(['coin']));
    }

    public function testTheValueOfAFaceTakesTheMinusSign(): void
    {
        $describer = new FaceDescriber(new CustomDice(new DieDefinition('fate', new Face('minus', 'Minus', -1), new Face('plus', 'Plus', 1))));

        self::assertSame(["Minus: worth \u{2212}1", 'Plus: worth 1'], array_column($describer->describe('fate'), 'description'));
    }

    public function testANumberIsWrittenWithItsSign(): void
    {
        self::assertSame(["\u{2212}2", '0', '2'], array_map(Words::number(...), [-2, 0, 2]));
        self::assertSame(["\u{2212}2", '0', '+2'], [Words::number(-2, true), Words::number(0, true), Words::number(2, true)]);
    }

    public function testAnUnknownDieIsRefused(): void
    {
        $this->expectException(CannotRoll::class);

        new FaceDescriber(Dice::customDice())->describe('wand');
    }

    public function testTheEnglishWordsAreThoseOfTheTranslationFile(): void
    {
        $file = (string) file_get_contents(\dirname(__DIR__, 3).'/translations/tilttek_accessible_dice.en.yaml');
        $words = new Words();

        foreach (Words::ENGLISH as $key => $english) {
            [$group, $name] = explode('.', $key);
            self::assertMatchesRegularExpression('{^'.preg_quote($group, '}').':\n(?:    .*\n)*?    '.preg_quote($name, '}').": '?".preg_quote($english, '}')."'?\n}m", $file, $key);
        }

        self::assertSame('unknown.key', $words->word('unknown.key'));
        self::assertSame('8-sided die', $words->word('die.standard', ['%sides%' => 8]));
        self::assertSame('Heads', $words->label('Heads'));
    }
}
