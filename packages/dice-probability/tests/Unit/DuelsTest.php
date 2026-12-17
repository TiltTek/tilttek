<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Custom\CustomDice;
use Tilttek\Dice\Custom\DieDefinition;
use Tilttek\Dice\Custom\Face;
use Tilttek\Dice\DiceRoller;
use Tilttek\DiceProbability\Distribution;
use Tilttek\DiceProbability\Duels;
use Tilttek\DiceProbability\Exact\Natural;
use Tilttek\DiceProbability\Probabilities;

#[CoversClass(Duels::class)]
#[CoversClass(Probabilities::class)]
final class DuelsTest extends TestCase
{
    public function testThreeDiceThatBeatEachOtherInALoop(): void
    {
        $custom = new CustomDice($this->die('a', 2, 2, 4, 4, 9, 9), $this->die('b', 1, 1, 6, 6, 8, 8), $this->die('c', 3, 3, 5, 5, 7, 7));
        $parser = new DiceRoller(customDice: $custom);
        $duels = new Probabilities($custom)->duels(['A' => $parser->parse('1d{a}'), 'B' => $parser->parse('1d{b}'), 'C' => $parser->parse('1d{c}')]);

        self::assertSame('20/36', (string) $duels->versus('A', 'B')->first);
        self::assertSame('20/36', (string) $duels->versus('B', 'C')->first);
        self::assertSame('20/36', (string) $duels->versus('C', 'A')->first);
        self::assertSame('5/1', (string) $duels->dice['A']->mean()->reduced());
        self::assertSame('5/1', (string) $duels->dice['C']->mean()->reduced());
        self::assertTrue($duels->beats('A', 'B'));
        self::assertFalse($duels->beats('B', 'A'));
        self::assertSame(['A', 'B', 'C'], $duels->cycle());
        self::assertTrue($duels->isIntransitive());
    }

    /**
     * Efron's dice: each beats the next in two rolls of three, the fourth the first; the third also beats the first.
     */
    public function testTheShortestCycleThroughTheFirstDieThatIsInOne(): void
    {
        $duels = new Duels([
            'low' => $this->faces(0),
            'A' => $this->faces(4, 4, 4, 4, 0, 0),
            'B' => $this->faces(3, 3, 3, 3, 3, 3),
            'C' => $this->faces(6, 6, 2, 2, 2, 2),
            'D' => $this->faces(5, 5, 5, 1, 1, 1),
        ]);

        self::assertSame('24/36', (string) $duels->versus('A', 'B')->first);
        self::assertSame('24/36', (string) $duels->versus('B', 'C')->first);
        self::assertSame('24/36', (string) $duels->versus('C', 'D')->first);
        self::assertSame('24/36', (string) $duels->versus('D', 'A')->first);
        self::assertTrue($duels->beats('C', 'A'));
        self::assertFalse($duels->beats('B', 'D'));
        self::assertFalse($duels->beats('D', 'B'));
        self::assertSame(['A', 'B', 'C'], $duels->cycle());
        // From D, which beats A alone, the way back goes around all four.
        self::assertSame(['D', 'A', 'B', 'C'], new Duels(['D' => $this->faces(5, 5, 5, 1, 1, 1), 'A' => $this->faces(4, 4, 4, 4, 0, 0), 'B' => $this->faces(3, 3, 3, 3, 3, 3), 'C' => $this->faces(6, 6, 2, 2, 2, 2)])->cycle());
    }

    public function testDiceThatCanBeRanked(): void
    {
        $parser = new DiceRoller();
        $duels = new Probabilities()->duels(['1' => $parser->parse('1d4'), '2' => $parser->parse('1d6'), '3' => $parser->parse('1d8'), 'same' => $parser->parse('1d8')]);

        self::assertTrue($duels->beats('3', '1'));
        self::assertFalse($duels->beats('3', 'same'));
        self::assertFalse($duels->beats('same', '3'));
        self::assertNull($duels->cycle());
        self::assertFalse($duels->isIntransitive());
    }

    /**
     * A die above all the others reaches their loop without being in it: each die is visited once on the way.
     */
    public function testALoopThatDoesNotComeBackToTheFirstDie(): void
    {
        $duels = new Duels(['top' => self::faces(10), 'A' => self::faces(2, 2, 4, 4, 9, 9), 'B' => self::faces(1, 1, 6, 6, 8, 8), 'C' => self::faces(3, 3, 5, 5, 7, 7)]);

        self::assertSame(['A', 'B', 'C'], $duels->cycle());
    }

    public function testNumericNamesComeBackAsTheyWereGiven(): void
    {
        $duels = new Duels(['1' => $this->faces(2, 2, 4, 4, 9, 9), '2' => $this->faces(1, 1, 6, 6, 8, 8), '3' => $this->faces(3, 3, 5, 5, 7, 7)]);

        self::assertSame(['1', '2', '3'], $duels->cycle());
    }

    public function testADuelTakesTwoDice(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A duel takes two dice or more; 1 given.');

        new Duels(['A' => $this->faces(1)]);
    }

    public function testAnUnknownDieIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('No die is named "Z" among the duels.');

        new Duels(['A' => $this->faces(1), 'B' => $this->faces(2)])->beats('A', 'Z');
    }

    private function die(string $name, int ...$values): DieDefinition
    {
        $faces = [];

        foreach (array_values($values) as $index => $value) {
            $faces[] = new Face($name.$index, (string) $value, $value);
        }

        return new DieDefinition($name, ...$faces);
    }

    private function faces(int ...$values): Distribution
    {
        return new Distribution(array_map(Natural::of(...), array_count_values($values)));
    }
}
