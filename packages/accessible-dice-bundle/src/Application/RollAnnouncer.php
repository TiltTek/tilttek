<?php

declare(strict_types=1);

namespace Tilttek\AccessibleDiceBundle\Application;

use Tilttek\Dice\Custom\Face;
use Tilttek\Dice\Expression\Constant;
use Tilttek\Dice\Expression\Negation;
use Tilttek\Dice\Expression\Node;
use Tilttek\Dice\Expression\Operation;
use Tilttek\Dice\Expression\Operator;
use Tilttek\Dice\Notation\NotationWriter;
use Tilttek\Dice\Result\Outputs;
use Tilttek\Dice\Result\PoolResult;
use Tilttek\Dice\Result\RolledDie;

/**
 * A roll in the sentence a screen reader announces: for each instruction, its expression, every die by the label of
 * its face or its value — a die that did not count said so —, then its total or what it gave; the roller's name first
 * when the page gives one.
 */
final readonly class RollAnnouncer
{
    public function __construct(
        private Words $words = new Words(),
    ) {
    }

    public function announce(PoolResult $result, ?string $name = null, ?string $locale = null): string
    {
        $writer = new NotationWriter();
        $lines = [];

        foreach ($result->results as $instruction) {
            $dice = [];

            foreach ($instruction->result->sets() as $set) {
                foreach ($set->dice as $die) {
                    $dice[] = $this->die($die, $locale);
                }
            }

            $expression = $writer->writeNode($instruction->expression);
            $outcome = $this->outcome($instruction->total(), $instruction->output(), $locale);
            $lines[] = [] === $dice
                ? $this->words->word('roll.without_dice', ['%expression%' => $expression, '%outcome%' => $outcome], $locale)
                : $this->words->word('roll.with_dice', ['%expression%' => $expression, '%dice%' => implode(', ', $dice), '%outcome%' => $outcome], $locale);
        }

        $roll = implode(' ', $lines);

        return null === $name ? $roll : $this->words->word('roll.by', ['%name%' => $name, '%roll%' => $roll], $locale);
    }

    /**
     * A roll on one line of text, readable on the page and by a screen reader alike: for each instruction, its
     * expression, every die, the modifier added to the dice and the total, both written with their sign —
     * `1d4-5: 2, modifier −5, total −3.` —; the sentence of `announce()` for an instruction that gives no total.
     */
    public function line(PoolResult $result, ?string $locale = null): string
    {
        $writer = new NotationWriter();
        $lines = [];

        foreach ($result->results as $instruction) {
            $total = $instruction->total();
            $dice = [];

            foreach ($instruction->result->sets() as $set) {
                foreach ($set->dice as $die) {
                    $dice[] = $this->die($die, $locale);
                }
            }

            $expression = $writer->writeNode($instruction->expression);

            if (null === $total || [] === $dice) {
                $outcome = $this->outcome($total, $instruction->output(), $locale);
                $lines[] = [] === $dice
                    ? $this->words->word('roll.without_dice', ['%expression%' => $expression, '%outcome%' => $outcome], $locale)
                    : $this->words->word('roll.with_dice', ['%expression%' => $expression, '%dice%' => implode(', ', $dice), '%outcome%' => $outcome], $locale);

                continue;
            }

            $modifier = $this->modifier($instruction->expression);
            $lines[] = null === $modifier
                ? $this->words->word('line.dice', ['%expression%' => $expression, '%dice%' => implode(', ', $dice), '%total%' => $this->signed($total)], $locale)
                : $this->words->word('line.modified', ['%expression%' => $expression, '%dice%' => implode(', ', $dice), '%modifier%' => $this->signed($modifier, true), '%total%' => $this->signed($total)], $locale);
        }

        return implode(' ', $lines);
    }

    /**
     * The fixed values added to or taken from the dice, `+3` of `2d6+3`, `-5` of `1d4-5`: the constants of the sums
     * and differences at the top of the expression; null when there are none.
     */
    private function modifier(Node $node, bool $negative = false): ?int
    {
        if ($node instanceof Constant) {
            return $negative ? -$node->value : $node->value;
        }

        if ($node instanceof Negation) {
            return $this->modifier($node->operand, !$negative);
        }

        if (!$node instanceof Operation || !\in_array($node->operator, [Operator::Add, Operator::Subtract], true)) {
            return null;
        }

        $left = $this->modifier($node->left, $negative);
        $right = $this->modifier($node->right, $negative !== (Operator::Subtract === $node->operator));

        return null === $left && null === $right ? null : ($left ?? 0) + ($right ?? 0);
    }

    /**
     * A number with the minus sign a screen reader says as "minus", where a hyphen may be read as a dash; a modifier
     * also with its plus sign.
     */
    private function signed(int $number, bool $plus = false): string
    {
        return match (true) {
            $number < 0 => "\u{2212}".abs($number),
            $plus && $number > 0 => '+'.$number,
            default => (string) $number,
        };
    }

    private function die(RolledDie $die, ?string $locale): string
    {
        $word = $die->face instanceof Face ? $this->words->label($die->face->label, $locale) : \sprintf('%d', $die->value);

        return $die->kept ? $word : $this->words->word('roll.dropped', ['%die%' => $word], $locale);
    }

    /**
     * @param int|string|list<int|string> $output
     */
    private function outcome(?int $total, int|string|array $output, ?string $locale): string
    {
        if (null !== $total) {
            return $this->words->word('roll.total', ['%total%' => $total], $locale);
        }

        $text = implode(', ', array_map(fn (int|string $item): string => \is_int($item) ? \sprintf('%d', $item) : $this->words->label($item, $locale), Outputs::items($output)));

        return '' === $text ? $this->words->word('roll.nothing', [], $locale) : $this->words->word('roll.gave', ['%text%' => $text], $locale);
    }
}
