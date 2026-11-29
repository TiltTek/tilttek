<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Formula;
use Tilttek\CharacterSheet\Internal\FormulaParser;
use Tilttek\CharacterSheet\Internal\Step;

#[CoversClass(Formula::class)]
#[CoversClass(FormulaParser::class)]
#[CoversClass(Step::class)]
#[CoversClass(InvalidFormula::class)]
final class FormulaTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string, 1: int, 2?: array<string, int>}>
     */
    public static function values(): iterable
    {
        yield 'a number' => ['42', 42];
        yield 'zero' => ['0', 0];
        yield 'leading zeros' => ['007', 7];
        yield 'addition' => ['2 + 3', 5];
        yield 'subtraction' => ['2 - 3', -1];
        yield 'subtraction is left to right' => ['10 - 3 - 2', 5];
        yield 'multiplication' => ['4 * 3', 12];
        yield 'precedence' => ['2 + 3 * 4', 14];
        yield 'precedence on the left' => ['3 * 4 + 2', 14];
        yield 'parentheses' => ['(2 + 3) * 4', 20];
        yield 'division rounds down' => ['7 / 2', 3];
        yield 'division of a negative rounds down' => ['-7 / 2', -4];
        yield 'division by a negative rounds down' => ['7 / -2', -4];
        yield 'division of two negatives' => ['-7 / -2', 3];
        yield 'exact negative division' => ['-8 / 2', -4];
        yield 'zero divided' => ['0 / 5', 0];
        yield 'division is left to right' => ['100 / 10 / 5', 2];
        yield 'a modifier' => ['(str - 10) / 2', -1, ['str' => 9]];
        yield 'a modifier up' => ['(str - 10) / 2', 2, ['str' => 15]];
        yield 'negation' => ['-x', -4, ['x' => 4]];
        yield 'double negation' => ['--5', 5];
        yield 'negation binds before multiplication' => ['-2 * 3', -6];
        yield 'abs' => ['abs(3 - 10)', 7];
        yield 'abs of a positive' => ['abs(3)', 3];
        yield 'min' => ['min(4, 2, 9)', 2];
        yield 'max' => ['max(4, 2, 9)', 9];
        yield 'max of eight' => ['max(1, 2, 3, 4, 5, 6, 7, 8)', 8];
        yield 'clamp below' => ['clamp(-3, 0, 5)', 0];
        yield 'clamp above' => ['clamp(8, 0, 5)', 5];
        yield 'clamp within' => ['clamp(3, 0, 5)', 3];
        yield 'clamp to one value' => ['clamp(3, 4, 4)', 4];
        yield 'a sign then more' => ['-2 + 5', 3];
        yield 'an abs then more' => ['abs(-3) + 1', 4];
        yield 'a min after an operand' => ['10 + min(4, 2)', 12];
        yield 'a max after an operand' => ['10 + max(4, 2, 3)', 14];
        yield 'a clamp after an operand' => ['1 + clamp(8, 0, 5)', 6];
        yield 'a call then more' => ['min(1, 2) + 3', 4];
        yield 'names with gear' => ['10 + dex_mod + gear.armour', 13, ['dex_mod' => 1, 'gear.armour' => 2]];
        yield 'tabs' => ["1\t+\t2", 3];
        yield 'the largest number' => ['1000000', 1_000_000];
        yield 'the largest number with zeros' => ['0001000000', 1_000_000];
        yield 'the largest value read' => ['x', Formula::MAX_VALUE, ['x' => Formula::MAX_VALUE]];
        yield 'the lowest value read' => ['x', -Formula::MAX_VALUE, ['x' => -Formula::MAX_VALUE]];
        yield 'the largest product' => ['x * 1000000', Formula::MAX_VALUE, ['x' => 1_000_000]];
        yield 'the lowest product' => ['x * -1000000', -Formula::MAX_VALUE, ['x' => 1_000_000]];
        yield 'a product by zero' => ['0 * x', 0, ['x' => Formula::MAX_VALUE]];
        yield 'the largest sum' => ['x + 1', Formula::MAX_VALUE, ['x' => Formula::MAX_VALUE - 1]];
        yield 'the lowest difference' => ['x - 1', -Formula::MAX_VALUE, ['x' => 1 - Formula::MAX_VALUE]];
    }

    /**
     * @param array<string, int> $values
     */
    #[DataProvider('values')]
    public function testItComputes(string $text, int $expected, array $values = []): void
    {
        self::assertSame($expected, Formula::parse($text)->evaluate($values));
    }

    public function testItKeepsItsTextAndItsNamesInTheOrderTheyFirstAppear(): void
    {
        $formula = Formula::parse('b + a * b + gear.x');

        self::assertSame('b + a * b + gear.x', $formula->text);
        self::assertSame('b + a * b + gear.x', (string) $formula);
        self::assertSame(['b', 'a', 'gear.x'], $formula->names);
        self::assertSame([], Formula::parse('min(1, 2)')->names);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function canonicals(): iterable
    {
        yield 'spaces' => ['( str - 10 ) / 2', '(str-10)/2'];
        yield 'redundant parentheses' => ['((a)) + (b * c)', 'a+b*c'];
        yield 'left to right' => ['(a - b) - c', 'a-b-c'];
        yield 'grouped on the right' => ['a - (b - c)', 'a-(b-c)'];
        yield 'grouped on the right of an addition' => ['a + (b + c)', 'a+(b+c)'];
        yield 'division grouped on the right' => ['a * (b / c)', 'a*(b/c)'];
        yield 'a sum multiplied' => ['(a + b) * c', '(a+b)*c'];
        yield 'multiplied by a sum' => ['c * (a + b)', 'c*(a+b)'];
        yield 'a product added' => ['a * b + c * d', 'a*b+c*d'];
        yield 'a negated sum' => ['-(a + b)', '-(a+b)'];
        yield 'a negated product' => ['-(a * b)', '-(a*b)'];
        yield 'a negated name' => ['-(a)', '-a'];
        yield 'a negated call' => ['-(max(a, b))', '-max(a,b)'];
        yield 'a double sign' => ['--a', '--a'];
        yield 'a sign then more' => ['-a + b', '-a+b'];
        yield 'a call after an operand' => ['1 + min(a, 2)', '1+min(a,2)'];
        yield 'a call then more' => ['max(a, 2) * b', 'max(a,2)*b'];
        yield 'a call' => ['clamp( a , 1 , 5 )', 'clamp(a,1,5)'];
        yield 'leading zeros' => ['007', '7'];
        yield 'zero' => ['000', '0'];
    }

    #[DataProvider('canonicals')]
    public function testItWritesItselfBackCanonically(string $text, string $canonical): void
    {
        $formula = Formula::parse($text);

        self::assertSame($canonical, $formula->canonical());
        self::assertSame($canonical, Formula::parse($canonical)->canonical());
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function refusals(): iterable
    {
        yield 'empty' => ['', 'A formula is not empty.'];
        yield 'blank' => [" \t ", 'A formula is not empty.'];
        yield 'too long' => [str_repeat('a', 257), 'A formula is 256 characters at most.'];
        yield 'unknown character' => ['1 + $x', 'The formula "1 + $x" holds an unexpected character at position 5.'];
        yield 'uppercase' => ['Str', 'The formula "Str" holds an unexpected character at position 1.'];
        yield 'line break' => ["1\n+ 2", "The formula \"1\n+ 2\" holds an unexpected character at position 2."];
        yield 'trailing' => ['1 2', 'The formula "1 2" has "2" where it should end.'];
        yield 'closing parenthesis' => ['1)', 'The formula "1)" has ")" where it should end.'];
        yield 'missing parenthesis' => ['(1 + 2', 'The formula lacks a ")".'];
        yield 'an unfinished operation' => ['1 +', 'The formula ends where a value is expected.'];
        yield 'an operator for a value' => ['1 + * 2', 'The formula has "*" where a value is expected.'];
        yield 'a comma outside a call' => ['1, 2', 'The formula "1, 2" has "," where it should end.'];
        yield 'a function without arguments' => ['abs', 'The formula lacks a "(".'];
        yield 'a function unclosed' => ['max(1, 2', 'The formula lacks a ")".'];
        yield 'abs of two' => ['abs(1, 2)', 'The function abs takes 1 argument.'];
        yield 'clamp of two' => ['clamp(1, 2)', 'The function clamp takes 3 arguments.'];
        yield 'clamp of four' => ['clamp(1, 2, 3, 4)', 'The function clamp takes 3 arguments.'];
        yield 'min of one' => ['min(1)', 'The function min takes 2 to 8 arguments.'];
        yield 'max of nine' => ['max(1, 2, 3, 4, 5, 6, 7, 8, 9)', 'The function max takes 2 to 8 arguments.'];
        yield 'a number too large' => ['1000001', 'A number of a formula is 1000000 at most.'];
        yield 'a number far too large' => ['99999999999999999999', 'A number of a formula is 1000000 at most.'];
        yield 'too deep in parentheses' => [str_repeat('(', 17).'1'.str_repeat(')', 17), 'A formula nests 16 levels at most.'];
        yield 'too deep in signs' => [str_repeat('-', 17).'1', 'A formula nests 16 levels at most.'];
        yield 'too deep in calls' => [str_repeat('abs(', 17).'1'.str_repeat(')', 17), 'A formula nests 16 levels at most.'];
        yield 'too many operands' => [implode('+', array_fill(0, 65, '1')), 'A formula holds 64 numbers and names at most.'];
        yield 'too many names' => [implode('+', array_fill(0, 65, 'a')), 'A formula holds 64 numbers and names at most.'];
    }

    #[DataProvider('refusals')]
    public function testItRefusesWhatItCannotRead(string $text, string $message): void
    {
        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains($message);

        Formula::parse($text);
    }

    public function testItReadsUpToItsBounds(): void
    {
        $name = str_repeat('a', 256);
        self::assertSame(3, Formula::parse($name)->evaluate([$name => 3]));
        self::assertSame(1, Formula::parse(str_repeat('(', 16).'1'.str_repeat(')', 16))->evaluate([]));
        self::assertSame(1, Formula::parse(str_repeat('-', 16).'1')->evaluate([]));
        self::assertSame(1, Formula::parse(str_repeat('abs(', 16).'1'.str_repeat(')', 16))->evaluate([]));
        self::assertSame(64, Formula::parse(implode('+', array_fill(0, 64, '1')))->evaluate([]));
    }

    public function testItLeavesTheNestingWhenAGroupIsClosed(): void
    {
        self::assertSame(30, Formula::parse(implode('+', array_fill(0, 30, '(1)')))->evaluate([]));
        self::assertSame(-30, Formula::parse(implode('+', array_fill(0, 30, '-1')))->evaluate([]));
        self::assertSame(30, Formula::parse(implode('+', array_fill(0, 30, 'abs(1)')))->evaluate([]));
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, int>, 2: string}>
     */
    public static function failures(): iterable
    {
        yield 'a name without value' => ['a + b', ['a' => 1], 'The formula "a + b" reads "b", which has no value.'];
        yield 'division by zero' => ['4 / (x - x)', ['x' => 3], 'The formula "4 / (x - x)" divides by zero.'];
        yield 'a value read too large' => ['x', ['x' => Formula::MAX_VALUE + 1], 'The formula "x" goes beyond 1000000000000.'];
        yield 'a value read too low' => ['x', ['x' => -Formula::MAX_VALUE - 1], 'The formula "x" goes beyond 1000000000000.'];
        yield 'a sum too large' => ['x + 1', ['x' => Formula::MAX_VALUE], 'The formula "x + 1" goes beyond 1000000000000.'];
        yield 'a difference too low' => ['x - 1', ['x' => -Formula::MAX_VALUE], 'The formula "x - 1" goes beyond 1000000000000.'];
        yield 'a product too large' => ['x * 1000000', ['x' => 1_000_001], 'The formula "x * 1000000" goes beyond 1000000000000.'];
        yield 'a product too low' => ['x * -1000000', ['x' => 1_000_001], 'The formula "x * -1000000" goes beyond 1000000000000.'];
        yield 'a product of negatives too large' => ['x * y', ['x' => -2, 'y' => -Formula::MAX_VALUE], 'The formula "x * y" goes beyond 1000000000000.'];
        yield 'an overflowing product' => ['x * x', ['x' => Formula::MAX_VALUE], 'The formula "x * x" goes beyond 1000000000000.'];
        yield 'a clamp upside down' => ['clamp(x, 5, 1)', ['x' => 3], 'The formula "clamp(x, 5, 1)" clamps between 5 and 1, a lowest bound above the highest.'];
    }

    /**
     * @param array<string, int> $values
     */
    #[DataProvider('failures')]
    public function testItRefusesWhatItCannotCompute(string $text, array $values, string $message): void
    {
        $formula = Formula::parse($text);

        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains($message);

        $formula->evaluate($values);
    }
}
