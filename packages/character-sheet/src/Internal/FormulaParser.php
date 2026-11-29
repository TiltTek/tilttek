<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Internal;

use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Formula;

/**
 * Reads the text of a formula into the steps `Formula` runs, in postfix order, refusing anything beyond its bounds.
 *
 * expression := term (("+" | "-") term)*
 * term       := unary (("*" | "/") unary)*
 * unary      := "-" unary | primary
 * primary    := number | name | function "(" expression ("," expression)* ")" | "(" expression ")"
 *
 * One instance reads one text, then is dropped.
 *
 * @internal
 */
final class FormulaParser
{
    /** The functions a formula calls, with the fewest and the most arguments each takes. */
    public const array FUNCTIONS = [
        'abs' => [1, 1],
        'clamp' => [3, 3],
        'max' => [2, 8],
        'min' => [2, 8],
    ];

    /** Each token, in one pass: the last group takes any other byte, which the formula refuses. */
    private const string TOKENS = '/[ \t]+|([0-9]+)|([a-z_][a-z0-9_]*(?:\.[a-z_][a-z0-9_]*)?)|([-+*\/(),])|(.)/s';

    /** @var list<array{0: string, 1: string}> the kind and the text of each token */
    private array $tokens = [];

    private int $position = 0;

    private int $depth = 0;

    private int $operands = 0;

    /** @var list<Step> */
    private array $program = [];

    /** @var array<string, true> */
    private array $names = [];

    /**
     * @return array{0: list<Step>, 1: list<string>} the steps, and the names in the order they first appear
     *
     * @throws InvalidFormula
     */
    public function parse(string $text): array
    {
        if ('' === trim($text, " \t")) {
            throw InvalidFormula::because('A formula is not empty.');
        }

        if (\strlen($text) > Formula::MAX_LENGTH) {
            throw InvalidFormula::because(\sprintf('A formula is %d characters at most.', Formula::MAX_LENGTH));
        }

        $this->tokenise($text);
        $this->expression();

        if ($this->position < \count($this->tokens)) {
            throw InvalidFormula::because(\sprintf('The formula "%s" has "%s" where it should end.', $text, $this->tokens[$this->position][1]));
        }

        return [$this->program, array_keys($this->names)];
    }

    /**
     * @throws InvalidFormula
     */
    private function tokenise(string $text): void
    {
        preg_match_all(self::TOKENS, $text, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE | \PREG_UNMATCHED_AS_NULL);

        foreach ($matches as $match) {
            if (isset($match[4][0])) {
                throw InvalidFormula::because(\sprintf('The formula "%s" holds an unexpected character at position %d.', $text, $match[4][1] + 1));
            }

            foreach ([1 => 'number', 2 => 'name', 3 => 'symbol'] as $group => $kind) {
                if (isset($match[$group][0])) {
                    $this->tokens[] = [$kind, $match[$group][0]];
                }
            }
        }
    }

    /**
     * @throws InvalidFormula
     */
    private function expression(): void
    {
        $this->term();

        while (null !== ($operator = $this->accept('+', '-'))) {
            $this->term();
            $this->program[] = new Step($operator);
        }
    }

    /**
     * @throws InvalidFormula
     */
    private function term(): void
    {
        $this->unary();

        while (null !== ($operator = $this->accept('*', '/'))) {
            $this->unary();
            $this->program[] = new Step($operator);
        }
    }

    /**
     * @throws InvalidFormula
     */
    private function unary(): void
    {
        if (null !== $this->accept('-')) {
            $this->deeper();
            $this->unary();
            --$this->depth;
            $this->program[] = new Step('neg');

            return;
        }

        $this->primary();
    }

    /**
     * @throws InvalidFormula
     */
    private function primary(): void
    {
        [$kind, $text] = $this->tokens[$this->position] ?? ['end', ''];

        if ('symbol' === $kind && '(' === $text) {
            ++$this->position;
            $this->deeper();
            $this->expression();
            $this->expect(')');
            --$this->depth;

            return;
        }

        if ('number' === $kind) {
            ++$this->position;
            $this->operand();
            $number = ltrim($text, '0');
            $value = (int) $number;

            if (\strlen($number) > 7 || $value > Formula::MAX_NUMBER) {
                throw InvalidFormula::because(\sprintf('A number of a formula is %d at most.', Formula::MAX_NUMBER));
            }

            $this->program[] = new Step('n', $value);

            return;
        }

        if ('name' === $kind) {
            ++$this->position;

            if (isset(self::FUNCTIONS[$text])) {
                $this->call($text);

                return;
            }

            $this->operand();
            $this->names[$text] = true;
            $this->program[] = new Step('v', name: $text);

            return;
        }

        throw InvalidFormula::because('end' === $kind ? 'The formula ends where a value is expected.' : \sprintf('The formula has "%s" where a value is expected.', $text));
    }

    /**
     * @throws InvalidFormula
     */
    private function call(string $function): void
    {
        $this->expect('(');
        $this->deeper();
        $arguments = 1;
        $this->expression();

        while (null !== $this->accept(',')) {
            ++$arguments;
            $this->expression();
        }

        $this->expect(')');
        --$this->depth;
        [$fewest, $most] = self::FUNCTIONS[$function];

        if ($arguments < $fewest || $arguments > $most) {
            throw InvalidFormula::because($fewest === $most ? \sprintf('The function %s takes %d argument%s.', $function, $fewest, 1 === $fewest ? '' : 's') : \sprintf('The function %s takes %d to %d arguments.', $function, $fewest, $most));
        }

        $this->program[] = new Step($function, $arguments);
    }

    /**
     * @throws InvalidFormula
     */
    private function deeper(): void
    {
        if (++$this->depth > Formula::MAX_DEPTH) {
            throw InvalidFormula::because(\sprintf('A formula nests %d levels at most.', Formula::MAX_DEPTH));
        }
    }

    /**
     * @throws InvalidFormula
     */
    private function operand(): void
    {
        if (++$this->operands > Formula::MAX_OPERANDS) {
            throw InvalidFormula::because(\sprintf('A formula holds %d numbers and names at most.', Formula::MAX_OPERANDS));
        }
    }

    private function accept(string ...$symbols): ?string
    {
        [$kind, $text] = $this->tokens[$this->position] ?? ['end', ''];

        if ('symbol' !== $kind || !\in_array($text, $symbols, true)) {
            return null;
        }

        ++$this->position;

        return $text;
    }

    /**
     * @throws InvalidFormula
     */
    private function expect(string $symbol): void
    {
        if (null === $this->accept($symbol)) {
            throw InvalidFormula::because(\sprintf('The formula lacks a "%s".', $symbol));
        }
    }
}
