<?php

declare(strict_types=1);

namespace Tilttek\AccessibleDiceBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\AccessibleDiceBundle\Application\RollAnnouncer;
use Tilttek\AccessibleDiceBundle\Application\Words;
use Tilttek\AccessibleDiceBundle\Tests\Unit\Fixture\Dice;
use Tilttek\Dice\Expression\Constant;
use Tilttek\Dice\Expression\Pool;
use Tilttek\Dice\Result\ExpressionResult;
use Tilttek\Dice\Result\Outputs;
use Tilttek\Dice\Result\PoolResult;
use Tilttek\Dice\Result\RolledDie;
use Tilttek\Dice\Result\TextResult;

#[CoversClass(RollAnnouncer::class)]
final class RollAnnouncerTest extends TestCase
{
    public function testARollInOneSentence(): void
    {
        $result = Dice::roll('4d6kh3+1');
        $dice = $result->results[0]->result->sets()[0]->dice;
        $words = array_map(static fn (RolledDie $die): string => $die->kept ? (string) $die->value : $die->value.' not counted', $dice);
        $total = $result->totals()[0];
        self::assertNotNull($total);

        self::assertSame(\sprintf('4d6kh3+1: %s. Total %d.', implode(', ', $words), $total), new RollAnnouncer()->announce($result));
        self::assertSame(\sprintf('Aelis rolled. 4d6kh3+1: %s. Total %d.', implode(', ', $words), $total), new RollAnnouncer()->announce($result, 'Aelis'));
    }

    public function testCustomFacesAreSaidByTheirLabel(): void
    {
        $result = Dice::roll('2d{gem}; 3');
        $labels = array_map(static fn (RolledDie $die): string => $die->face->label ?? '', $result->results[0]->result->sets()[0]->dice);

        self::assertSame(\sprintf('2d{gem}: %1$s. Result: %1$s. 3: Total 3.', implode(', ', $labels)), new RollAnnouncer()->announce($result));
    }

    public function testTheSentenceIsTranslated(): void
    {
        $announcer = new RollAnnouncer(new Words(Dice::translator()));
        $coin = Dice::roll('1d{coin}');
        $face = $coin->results[0]->result->sets()[0]->dice[0]->face?->id;

        self::assertSame('heads' === $face ? '1d{coin} : Pile. Total 1.' : '1d{coin} : Face. Total 0.', $announcer->announce($coin));
        self::assertSame('Brom a lancé. 1d{coin} : '.('heads' === $face ? 'Pile. Total 1.' : 'Face. Total 0.'), $announcer->announce($coin, 'Brom'));
        self::assertSame('heads' === $face ? '1d{coin}: Heads. Total 1.' : '1d{coin}: Tails. Total 0.', $announcer->announce($coin, locale: 'en'));
    }

    public function testATextAListAndNothing(): void
    {
        self::assertSame('"fire": Result: fire.', new RollAnnouncer()->announce(Dice::roll('"fire"')));
        $list = Dice::roll('2L[coin,7]');
        $items = Outputs::items($list->results[0]->output());
        self::assertCount(2, $items);
        self::assertSame('2L[coin,7]: Result: '.implode(', ', $items).'.', new RollAnnouncer()->announce($list));
        self::assertSame('2L[coin,7] : Résultat : '.str_replace('coin', 'pièce', implode(', ', $items)).'.', new RollAnnouncer(new Words(Dice::translator()))->announce($list));

        $nothing = new PoolResult(new Pool(new Constant(0)), [new ExpressionResult(new Constant(0), new TextResult(''))]);
        self::assertSame('0: No result.', new RollAnnouncer()->announce($nothing));
        self::assertSame('0 : Aucun résultat.', new RollAnnouncer(new Words(Dice::translator()))->announce($nothing));
    }

    public function testANegativeNumberTakesTheMinusSign(): void
    {
        $french = new RollAnnouncer(new Words(Dice::translator()));

        self::assertSame("1d1-4: 1. Total \u{2212}3.", new RollAnnouncer()->announce(Dice::roll('1d1-4')));
        self::assertSame("1d1-4 : 1. Total \u{2212}3.", $french->announce(Dice::roll('1d1-4')));
        self::assertSame('1d1-1: 1. Total 0.', new RollAnnouncer()->announce(Dice::roll('1d1-1')));
        self::assertSame("1dF: \u{2212}1. Total \u{2212}1.", new RollAnnouncer()->announce(Dice::roll('1dF')));
        self::assertSame("1dF: \u{2212}1, total \u{2212}1.", new RollAnnouncer()->line(Dice::roll('1dF')));
    }

    public function testOfManyDiceTheNumberAndTheTotal(): void
    {
        $announcer = new RollAnnouncer();
        $twenty = implode(', ', array_fill(0, 20, '1'));

        self::assertSame('20d1: '.$twenty.'. Total 20.', $announcer->announce(Dice::roll('20d1')));
        self::assertSame('21d1: 21 dice. Total 21. 1d1: 1. Total 1.', $announcer->announce(Dice::roll('21d1; 1d1')));
        self::assertSame('11d1+10d1: 21 dice. Total 21.', $announcer->announce(Dice::roll('11d1+10d1')));
        self::assertSame('21d1 : 21 dés. Total 21.', new RollAnnouncer(new Words(Dice::translator()))->announce(Dice::roll('21d1')));
        self::assertSame('21d1: '.$twenty.', 1, total 21.', $announcer->line(Dice::roll('21d1')));
        self::assertStringContainsString(': 21 dice. ', $announcer->announce(Dice::roll('{11d1, 10d1}kh1')));
        // The two totals of the group are no dice: twenty are named.
        self::assertStringContainsString(': '.$twenty.', ', $announcer->announce(Dice::roll('{10d1, 10d1}kh1')));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function lines(): iterable
    {
        yield 'a positive total' => ['2d1+3', '2d1+3: 1, 1, modifier +3, total 5.'];
        yield 'a total of zero' => ['1d1-1', "1d1-1: 1, modifier \u{2212}1, total 0."];
        yield 'a negative total' => ['1d1-4', "1d1-4: 1, modifier \u{2212}4, total \u{2212}3."];
        yield 'a negated die' => ['-1d1+2', '-1d1+2: 1, modifier +2, total 1.'];
        yield 'a constant taken from a constant' => ['1d1-(2-5)', '1d1-(2-5): 1, modifier +3, total 4.'];
        yield 'a negated constant' => ['1d1+-2', "1d1+-2: 1, modifier \u{2212}2, total \u{2212}1."];
        yield 'a modifier of zero' => ['1d1+2-2', '1d1+2-2: 1, modifier 0, total 1.'];
        yield 'a modifier before the dice' => ['3+1d1', '3+1d1: 1, modifier +3, total 4.'];
        yield 'no modifier' => ['2d1', '2d1: 1, 1, total 2.'];
        yield 'two sets of dice' => ['1d1-2d1', "1d1-2d1: 1, 1, 1, total \u{2212}1."];
        yield 'a product is no modifier' => ['1d1*3', '1d1*3: 1, total 3.'];
        yield 'a modifier beside a product' => ['1d1*3-5', "1d1*3-5: 1, modifier \u{2212}5, total \u{2212}2."];
    }

    #[DataProvider('lines')]
    public function testARollOnOneLineWithTheModifierAndTheSignedTotal(string $expression, string $line): void
    {
        self::assertSame($line, new RollAnnouncer()->line(Dice::roll($expression)));
    }

    public function testTheLineIsTranslatedAndKeepsTheSentenceOfWhatGivesNoTotal(): void
    {
        $announcer = new RollAnnouncer(new Words(Dice::translator()));

        self::assertSame("1d1-4 : 1, modificateur \u{2212}4, total \u{2212}3. 1d1 : 1, total 1.", $announcer->line(Dice::roll('1d1-4; 1d1')));
        self::assertSame('1d1-4: 1, modifier −4, total −3.', $announcer->line(Dice::roll('1d1-4'), 'en'));
        self::assertSame('"fire": Result: fire. 3: Total 3.', new RollAnnouncer()->line(Dice::roll('"fire"; 3')));
        $labels = array_map(static fn (RolledDie $die): string => $die->face->label ?? '', ($gems = Dice::roll('2d{gem}'))->results[0]->result->sets()[0]->dice);
        self::assertSame(\sprintf('2d{gem}: %1$s. Result: %1$s.', implode(', ', $labels)), new RollAnnouncer()->line($gems));
    }
}
