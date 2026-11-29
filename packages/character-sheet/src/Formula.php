<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Override;
use Stringable;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Internal\FormulaParser;
use Tilttek\CharacterSheet\Internal\Step;

/**
 * A bounded integer formula of the rules — `(str - 10) / 2`, `10 + dex_mod + gear.armour`, `max(1, level / 4)` —: whole
 * numbers, names, `+`, `-`, `*`, `/` rounded down, parentheses and the functions `abs`, `min`, `max` and `clamp`. It
 * holds no loop, no condition and no call beyond those, so it always ends, in steps bounded by its length.
 */
final readonly class Formula implements Stringable
{
    /** The longest text of a formula, in bytes. */
    public const int MAX_LENGTH = 256;

    /** The deepest nesting of parentheses, calls and signs. */
    public const int MAX_DEPTH = 16;

    /** The most numbers and names of one formula. */
    public const int MAX_OPERANDS = 64;

    /** The largest number written in a formula. */
    public const int MAX_NUMBER = 1_000_000;

    /** The largest value, positive or negative, a formula reaches or reads, at any step. */
    public const int MAX_VALUE = 1_000_000_000_000;

    /**
     * @param list<Step>   $program the steps, in postfix order
     * @param list<string> $names   the names it reads, in the order they first appear
     */
    private function __construct(public string $text, private array $program, public array $names)
    {
    }

    /**
     * @throws InvalidFormula when the text is empty, too long, nested too deep, holds too many operands, an unknown
     *                        character or function, a number too large, or is not a formula
     */
    public static function parse(string $text): self
    {
        [$program, $names] = new FormulaParser()->parse($text);

        return new self($text, $program, $names);
    }

    /**
     * The value of the formula.
     *
     * @param array<string, int> $values the value of each name it reads
     *
     * @throws InvalidFormula when a name has no value, a value read is beyond `MAX_VALUE`, the formula divides by zero,
     *                        or a step goes beyond `MAX_VALUE`
     */
    public function evaluate(array $values): int
    {
        /** @var list<int> $stack */
        $stack = [];

        foreach ($this->program as $step) {
            $operation = $step->operation;

            if ('n' === $operation) {
                $stack[] = $step->number;

                continue;
            }

            if ('v' === $operation) {
                $value = $values[$step->name] ?? throw InvalidFormula::because(\sprintf('The formula "%s" reads "%s", which has no value.', $this->text, $step->name));
                $stack[] = $this->bounded($value);

                continue;
            }

            if ('neg' === $operation || 'abs' === $operation) {
                /** @var int $value a sign or a call has its operand on the stack */
                $value = array_pop($stack);
                $stack[] = 'neg' === $operation ? -$value : abs($value);

                continue;
            }

            if ('min' === $operation || 'max' === $operation || 'clamp' === $operation) {
                /** @var non-empty-list<int> $arguments a call takes one argument at least */
                $arguments = array_splice($stack, -$step->number);
                $stack[] = match ($operation) {
                    'min' => min($arguments),
                    'max' => max($arguments),
                    default => $this->clamp($arguments[0], $arguments[1], $arguments[2]),
                };

                continue;
            }

            /** @var int $right an operator has its two operands on the stack */
            $right = array_pop($stack);
            /** @var int $left */
            $left = array_pop($stack);
            $stack[] = $this->bounded(match ($operation) {
                '+' => $left + $right,
                '-' => $left - $right,
                '*' => $this->multiply($left, $right),
                default => $this->divide($left, $right),
            });
        }

        /** @var int $result the program leaves its value alone on the stack */
        $result = array_pop($stack);

        return $result;
    }

    /**
     * The formula as it was written.
     */
    #[Override]
    public function __toString(): string
    {
        return $this->text;
    }

    /**
     * The formula written back in one canonical way: without spaces or leading zeros, with only the parentheses that
     * keep its steps. It is never longer than the text it was read from, and reads back to the same steps.
     */
    public function canonical(): string
    {
        /** @var list<array{0: string, 1: int}> $stack each text, and how tightly it binds: 1 for + and -, 2 for * and /, 3 otherwise */
        $stack = [];

        foreach ($this->program as $step) {
            $operation = $step->operation;

            if ('n' === $operation) {
                $stack[] = [(string) $step->number, 3];

                continue;
            }

            if ('v' === $operation) {
                $stack[] = [$step->name, 3];

                continue;
            }

            if ('neg' === $operation) {
                /** @var array{0: string, 1: int} $operand */
                $operand = array_pop($stack);
                [$text, $binding] = $operand;
                $stack[] = ['-'.($binding < 3 ? '('.$text.')' : $text), 3];

                continue;
            }

            if (isset(FormulaParser::FUNCTIONS[$operation])) {
                $arguments = array_splice($stack, -$step->number);
                $stack[] = [$operation.'('.implode(',', array_column($arguments, 0)).')', 3];

                continue;
            }

            $binding = '+' === $operation || '-' === $operation ? 1 : 2;
            /** @var array{0: string, 1: int} $rightOperand */
            $rightOperand = array_pop($stack);
            /** @var array{0: string, 1: int} $leftOperand */
            $leftOperand = array_pop($stack);
            [$right, $rightBinding] = $rightOperand;
            [$left, $leftBinding] = $leftOperand;
            $stack[] = [($leftBinding < $binding ? '('.$left.')' : $left).$operation.($rightBinding <= $binding ? '('.$right.')' : $right), $binding];
        }

        /** @var array{0: string, 1: int} $whole */
        $whole = array_pop($stack);

        return $whole[0];
    }

    /**
     * @throws InvalidFormula
     */
    private function bounded(int $value): int
    {
        if ($value > self::MAX_VALUE || $value < -self::MAX_VALUE) {
            throw InvalidFormula::because(\sprintf('The formula "%s" goes beyond %d.', $this->text, self::MAX_VALUE));
        }

        return $value;
    }

    /**
     * @throws InvalidFormula
     */
    private function multiply(int $left, int $right): int
    {
        if (0 !== $left && abs($right) > intdiv(self::MAX_VALUE, abs($left))) {
            throw InvalidFormula::because(\sprintf('The formula "%s" goes beyond %d.', $this->text, self::MAX_VALUE));
        }

        return $left * $right;
    }

    /**
     * Divides, rounded down: `-1 / 2` is -1, as the modifiers of most systems count.
     *
     * @throws InvalidFormula
     */
    private function divide(int $left, int $right): int
    {
        if (0 === $right) {
            throw InvalidFormula::because(\sprintf('The formula "%s" divides by zero.', $this->text));
        }

        $quotient = intdiv($left, $right);

        return 0 !== $left % $right && ($left < 0) !== ($right < 0) ? $quotient - 1 : $quotient;
    }

    /**
     * @throws InvalidFormula
     */
    private function clamp(int $value, int $lowest, int $highest): int
    {
        if ($lowest > $highest) {
            throw InvalidFormula::because(\sprintf('The formula "%s" clamps between %d and %d, a lowest bound above the highest.', $this->text, $lowest, $highest));
        }

        return max($lowest, min($highest, $value));
    }
}
