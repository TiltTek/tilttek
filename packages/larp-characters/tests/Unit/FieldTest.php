<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\FieldType;
use Tilttek\LarpCharacters\Text;
use Tilttek\LarpCharacters\Visibility;

#[CoversClass(Field::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidLarpCharacters::class)]
final class FieldTest extends TestCase
{
    public function testAFieldIsOptionalAndForThePlayerByDefault(): void
    {
        $field = Field::text('title', 'Title');

        self::assertSame('title', $field->key);
        self::assertSame('Title', $field->label);
        self::assertSame(FieldType::Text, $field->type);
        self::assertFalse($field->required);
        self::assertSame(Visibility::Player, $field->visibility);
        self::assertSame(200, $field->maxLength);
        self::assertSame([], $field->options);
        self::assertSame(1, $field->maxItems);
    }

    public function testTheDefaultsOfEachType(): void
    {
        self::assertSame(10_000, Field::longText('b', 'B')->maxLength);
        self::assertSame(FieldType::LongText, Field::longText('b', 'B')->type);

        $number = Field::number('n', 'N');
        self::assertSame(FieldType::Number, $number->type);
        self::assertSame(0, $number->min);
        self::assertSame(1_000_000_000, $number->max);

        $choice = Field::choice('c', 'C', ['A', 'B']);
        self::assertSame(FieldType::Choice, $choice->type);
        self::assertSame(['A', 'B'], $choice->options);
        self::assertSame(FieldType::Choices, Field::choices('c', 'C', ['A'])->type);
        self::assertSame(FieldType::YesNo, Field::yesNo('y', 'Y')->type);

        $list = Field::list('l', 'L');
        self::assertSame(FieldType::List, $list->type);
        self::assertSame(20, $list->maxItems);
        self::assertSame(200, $list->maxLength);
    }

    public function testTheWithersGiveANewField(): void
    {
        $field = Field::choice('faction', 'Faction', ['North']);
        $changed = $field->required()->forTeam()->withLabel('Allegiance');

        self::assertFalse($field->required);
        self::assertSame(Visibility::Player, $field->visibility);
        self::assertSame('Faction', $field->label);
        self::assertTrue($changed->required);
        self::assertSame(Visibility::Team, $changed->visibility);
        self::assertSame('Allegiance', $changed->label);
        self::assertSame('faction', $changed->key);
        self::assertSame(['North'], $changed->options);
        self::assertSame(FieldType::Choice, $changed->type);
        self::assertFalse($changed->required(false)->required);
        self::assertSame(Visibility::Player, $changed->withVisibility(Visibility::Player)->visibility);

        $number = Field::number('n', 'N', -3, 7)->required()->forTeam()->withLabel('M');
        self::assertSame([-3, 7], [$number->min, $number->max]);

        $list = Field::list('l', 'L', 4, 9)->required()->forTeam()->withLabel('M');
        self::assertSame([4, 9], [$list->maxItems, $list->maxLength]);
        self::assertSame(9, $list->required(false)->maxLength);
        self::assertSame(4, $list->withVisibility(Visibility::Player)->maxItems);
    }

    /**
     * @return iterable<string, array{Closure(): Field, string}>
     */
    public static function refusedFields(): iterable
    {
        yield 'key from a dot' => [static fn (): Field => Field::text('.x', 'X'), 'A field key is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; ".x" is not.'];
        yield 'key of 65' => [static fn (): Field => Field::text(str_repeat('k', 65), 'X'), 'A field key is'];
        yield 'blank label' => [static fn (): Field => Field::text('x', ' '), 'The label of field "x" is one line of 1 to 200 characters, not blank.'];
        yield 'label of 201' => [static fn (): Field => Field::text('x', str_repeat('l', 201)), 'The label of field "x"'];
        yield 'label on two lines' => [static fn (): Field => Field::text('x', "a\nb"), 'The label of field "x"'];
        yield 'label with a return' => [static fn (): Field => Field::text('x', "a\rb"), 'The label of field "x"'];
        yield 'label not UTF-8' => [static fn (): Field => Field::text('x', "\xff"), 'The label of field "x"'];
        yield 'new label' => [static fn (): Field => Field::text('x', 'X')->withLabel(''), 'The label of field "x"'];
        yield 'text of 0' => [static fn (): Field => Field::text('x', 'X', 0), 'Field "x" holds texts of 1 to 100000 characters at most.'];
        yield 'text of 100 001' => [static fn (): Field => Field::text('x', 'X', 100_001), 'Field "x" holds texts of 1 to 100000 characters at most.'];
        yield 'long text of 0' => [static fn (): Field => Field::longText('x', 'X', 0), 'Field "x" holds texts'];
        yield 'list lines of 0' => [static fn (): Field => Field::list('x', 'X', 1, 0), 'Field "x" holds texts'];
        yield 'list of 0' => [static fn (): Field => Field::list('x', 'X', 0), 'Field "x" holds 1 to 500 lines at most.'];
        yield 'list of 501' => [static fn (): Field => Field::list('x', 'X', 501), 'Field "x" holds 1 to 500 lines at most.'];
        yield 'number below' => [static fn (): Field => Field::number('x', 'X', -1_000_000_001), 'Field "x" has bounds in order, within 1000000000 of zero.'];
        yield 'number above' => [static fn (): Field => Field::number('x', 'X', 0, 1_000_000_001), 'Field "x" has bounds in order'];
        yield 'number out of order' => [static fn (): Field => Field::number('x', 'X', 2, 1), 'Field "x" has bounds in order'];
        yield 'no options' => [static fn (): Field => Field::choice('x', 'X', []), 'Field "x" has a list of 1 to 100 options.'];
        yield '101 options' => [static fn (): Field => Field::choices('x', 'X', array_map(strval(...), range(1, 101))), 'Field "x" has a list of 1 to 100 options.'];
        yield 'option twice' => [static fn (): Field => Field::choice('x', 'X', ['A', 'B', 'A']), 'Field "x" has the option "A" twice.'];
        yield 'option of 101' => [static fn (): Field => Field::choice('x', 'X', [str_repeat('o', 101)]), 'An option of field "x" is one line of 1 to 100 characters, not blank.'];
        yield 'number key' => [static fn (): Field => Field::number('-x', 'X'), 'A field key is'];
        yield 'list key' => [static fn (): Field => Field::list('-x', 'X'), 'A field key is'];
    }

    /**
     * @param Closure(): Field $build
     */
    #[DataProvider('refusedFields')]
    public function testAFieldOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testTheLastAllowedShapes(): void
    {
        self::assertSame(str_repeat('k', 64), Field::text(str_repeat('k', 64), 'X')->key);
        self::assertSame('9', Field::text('9', 'X')->key);
        self::assertSame(str_repeat('é', 200), Field::text('x', str_repeat('é', 200))->label);
        self::assertSame(1, Field::text('x', 'X', 1)->maxLength);
        self::assertSame(100_000, Field::longText('x', 'X', 100_000)->maxLength);
        self::assertSame(1, Field::list('x', 'X', 1, 1)->maxItems);
        self::assertSame(500, Field::list('x', 'X', 500)->maxItems);
        self::assertSame(100_000, Field::list('x', 'X', 1, 100_000)->maxLength);
        self::assertSame(-1_000_000_000, Field::number('x', 'X', -1_000_000_000, 1_000_000_000)->min);
        self::assertSame(5, Field::number('x', 'X', 5, 5)->max);
        self::assertCount(100, Field::choice('x', 'X', array_map(strval(...), range(1, 100)))->options);
        self::assertSame([str_repeat('o', 100)], Field::choices('x', 'X', [str_repeat('o', 100)])->options);
        self::assertSame(0, Field::yesNo('x', 'X')->maxLength);
        self::assertSame([0, 0], [Field::text('x', 'X')->min, Field::text('x', 'X')->max]);
        self::assertSame([0, 0], [Field::choice('x', 'X', ['A'])->min, Field::list('x', 'X')->max]);
        self::assertSame(0, Field::choice('x', 'X', ['A'])->maxLength);
        self::assertSame(0, Field::number('x', 'X')->maxLength);
    }

    /**
     * @return iterable<string, array{Field, mixed, mixed}>
     */
    public static function acceptedValues(): iterable
    {
        yield 'text' => [Field::text('t', 'T', 3), 'abc', 'abc'];
        yield 'text with spaces' => [Field::text('t', 'T', 3), ' a ', ' a '];
        yield 'text of accents' => [Field::text('t', 'T', 3), 'éèà', 'éèà'];
        yield 'long text' => [Field::longText('t', 'T', 6), "a\nb\r\nc", "a\nb\r\nc"];
        yield 'number at min' => [Field::number('n', 'N', -2, 4), -2, -2];
        yield 'number at max' => [Field::number('n', 'N', -2, 4), 4, 4];
        yield 'choice' => [Field::choice('c', 'C', ['A', 'B']), 'B', 'B'];
        yield 'choices reordered' => [Field::choices('c', 'C', ['A', 'B', 'C']), ['C', 'A'], ['A', 'C']];
        yield 'all choices' => [Field::choices('c', 'C', ['A', 'B']), ['B', 'A'], ['A', 'B']];
        yield 'yes' => [Field::yesNo('y', 'Y'), true, true];
        yield 'no' => [Field::yesNo('y', 'Y'), false, false];
        yield 'list at max' => [Field::list('l', 'L', 2, 3), ['abc', 'd'], ['abc', 'd']];
        yield 'list of one' => [Field::list('l', 'L', 2, 3), ['d'], ['d']];
    }

    #[DataProvider('acceptedValues')]
    public function testAFieldAcceptsItsValues(Field $field, mixed $value, mixed $expected): void
    {
        self::assertSame($expected, $field->accept($value));
    }

    /**
     * @return iterable<string, array{Field, mixed, string}>
     */
    public static function refusedValues(): iterable
    {
        $text = Field::text('t', 'T', 3);
        $long = Field::longText('t', 'T', 3);
        $number = Field::number('n', 'N', -2, 4);
        $choice = Field::choice('c', 'C', ['A', 'B']);
        $choices = Field::choices('c', 'C', ['A', 'B']);
        $list = Field::list('l', 'L', 2, 3);

        yield 'text too long' => [$text, 'abcd', 'Field "t" holds one line of 1 to 3 characters, not blank.'];
        yield 'text blank' => [$text, '   ', 'Field "t" holds one line'];
        yield 'text empty' => [$text, '', 'Field "t" holds one line'];
        yield 'text on two lines' => [$text, "a\nb", 'Field "t" holds one line'];
        yield 'text not UTF-8' => [$text, "\xc3", 'Field "t" holds one line'];
        yield 'text not a string' => [$text, 12, 'Field "t" holds one line'];
        yield 'long text too long' => [$long, "a\nbc", 'Field "t" holds a text of 1 to 3 characters, not blank.'];
        yield 'long text blank' => [$long, "\n ", 'Field "t" holds a text'];
        yield 'long text not a string' => [$long, ['a'], 'Field "t" holds a text'];
        yield 'number below' => [$number, -3, 'Field "n" holds a whole number from -2 to 4.'];
        yield 'number above' => [$number, 5, 'Field "n" holds a whole number'];
        yield 'number as text' => [$number, '3', 'Field "n" holds a whole number'];
        yield 'number as float' => [$number, 3.0, 'Field "n" holds a whole number'];
        yield 'choice unknown' => [$choice, 'a', 'Field "c" holds one of its options.'];
        yield 'choice not a string' => [$choice, ['A'], 'Field "c" holds one of its options.'];
        yield 'choices empty' => [$choices, [], 'Field "c" holds a list of its options, each once, at least one.'];
        yield 'choices twice' => [$choices, ['A', 'A'], 'Field "c" holds a list of its options'];
        yield 'choices unknown' => [$choices, ['A', 'C'], 'Field "c" holds a list of its options'];
        yield 'choices not strings' => [$choices, [1], 'Field "c" holds a list of its options'];
        yield 'choices a map' => [$choices, ['x' => 'A'], 'Field "c" holds a list of its options'];
        yield 'choices a string' => [$choices, 'A', 'Field "c" holds a list of its options'];
        yield 'yes-no as int' => [Field::yesNo('y', 'Y'), 1, 'Field "y" holds true or false.'];
        yield 'list empty' => [$list, [], 'Field "l" holds a list of 1 to 2 lines of 1 to 3 characters, not blank.'];
        yield 'list too long' => [$list, ['a', 'b', 'c'], 'Field "l" holds a list'];
        yield 'list line too long' => [$list, ['abcd'], 'Field "l" holds a list'];
        yield 'list line blank' => [$list, ['a', ' '], 'Field "l" holds a list'];
        yield 'list line not a string' => [$list, ['a', 2], 'Field "l" holds a list'];
        yield 'list a map' => [$list, ['x' => 'a'], 'Field "l" holds a list'];
        yield 'list a string' => [$list, 'a', 'Field "l" holds a list'];
    }

    #[DataProvider('refusedValues')]
    public function testAFieldRefusesOtherValues(Field $field, mixed $value, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        $field->accept($value);
    }
}
