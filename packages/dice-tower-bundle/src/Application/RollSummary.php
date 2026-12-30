<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application;

/**
 * The least of a recorded roll that a tower shows: for each instruction, its expression, its total, what it gave, and
 * each set of dice with the custom die it names and every die — its value, its face and whether it counted. The totals
 * of a group, `{4d6, 3d8}kh1`, are a set of their own, `totals`; each set rolled for one of them says the rank of that
 * set, `group`, and which total it made, `place`, from 0. The reading is bounded: it goes no deeper than `DEPTH` levels
 * of the detail and keeps no more than `DICE` dice, `partial` saying that some were left out, and skips whatever does
 * not have the shape the journal writes.
 *
 * @phpstan-type DiceSet array{notation: string, die: ?string, dice: list<array{value: int, face: ?string, kept: bool}>, group?: ?int, place?: ?int, totals?: bool}
 * @phpstan-type Instruction array{expression: string, total: ?int, output: int|string|list<int|string>, sets: list<DiceSet>, partial?: bool}
 */
final class RollSummary
{
    public const int DEPTH = 512;

    public const int DICE = 500;

    private const string CUSTOM_DIE = '/\{([a-z][a-z0-9_-]{0,31})\}/';

    /** The name the journal gives, among the parts of a group, to what each of its expressions rolled. */
    private const string GROUP_PART = '/^expression-([1-9]\d{0,8})$/D';

    /**
     * @var list<DiceSet>
     */
    private array $sets = [];

    private bool $partial = false;

    private int $dice = 0;

    private function __construct()
    {
    }

    /**
     * @param list<array<string, mixed>> $result the result as the journal keeps it, in the form of `PoolResult::toArray()`
     *
     * @return list<array{expression: string, total: ?int, output: int|string|list<int|string>, sets: list<DiceSet>, partial: bool}>
     */
    public static function of(array $result): array
    {
        $summary = new self();
        $instructions = [];

        foreach ($result as $instruction) {
            $summary->sets = [];
            $summary->partial = false;
            $detail = $instruction['detail'] ?? null;

            if (\is_array($detail)) {
                $summary->read($detail, 1, null, null);
            }

            $total = $instruction['total'] ?? null;
            $expression = $instruction['expression'] ?? null;
            $instructions[] = [
                'expression' => \is_string($expression) ? $expression : '',
                'total' => \is_int($total) ? $total : null,
                'output' => self::output($instruction['output'] ?? null),
                'sets' => $summary->sets,
                'partial' => $summary->partial,
            ];
        }

        return $instructions;
    }

    /**
     * @return int|string|list<int|string>
     */
    private static function output(mixed $output): int|string|array
    {
        if (\is_int($output) || \is_string($output)) {
            return $output;
        }

        if (!\is_array($output)) {
            return '';
        }

        return array_values(array_filter($output, static fn (mixed $item): bool => \is_int($item) || \is_string($item)));
    }

    /**
     * @param array<mixed> $node
     * @param ?int         $group the rank of the totals of the group the node was rolled for
     * @param ?int         $place which of these totals it made
     */
    private function read(array $node, int $depth, ?int $group, ?int $place): void
    {
        if ($depth > self::DEPTH) {
            // A leaf, a constant or a text, hides no dice.
            $this->partial = $this->partial || array_any($node, static fn (mixed $child): bool => \is_array($child));

            return;
        }

        $places = [];

        if ('dice' === ($node['type'] ?? null) && \is_array($node['dice'] ?? null)) {
            $parts = \is_array($node['parts'] ?? null) ? $node['parts'] : [];
            $places = $this->places($parts);
            $dice = [] === $places ? $node['dice'] : $this->byPlace($node['dice'], $parts, $places);
            $this->set($node, $dice, $group, $place, [] !== $places);
        }

        $rank = \count($this->sets) - 1;

        foreach ($node as $key => $child) {
            if ('dice' === $key || !\is_array($child)) {
                continue;
            }

            $expressions = 'parts' === $key ? $places : [];

            if ([] === $expressions) {
                $this->read($child, $depth + 1, $group, $place);

                continue;
            }

            foreach ($child as $name => $part) {
                if (\is_array($part)) {
                    $this->read($part, $depth + 2, isset($expressions[$name]) ? $rank : $group, $expressions[$name] ?? $place);
                }
            }
        }
    }

    /**
     * The place of the total each part of a group made, by the name of the part; none for the dice of another set.
     *
     * @param array<mixed> $parts
     *
     * @return array<array-key, int>
     */
    private function places(array $parts): array
    {
        $places = [];

        foreach (array_keys($parts) as $name) {
            if (1 === preg_match(self::GROUP_PART, (string) $name, $match)) {
                $places[$name] = (int) $match[1] - 1;
            }
        }

        return $places;
    }

    /**
     * The totals of a group in the order of its expressions: a group that sorts them, `{4d6, 3d8}kh1sd`, lists them by
     * value in the journal. Each total is found by what its expression gave, equal ones being listed in their order.
     *
     * @param array<mixed>          $totals
     * @param array<mixed>          $parts
     * @param array<array-key, int> $places
     *
     * @return array<mixed>
     */
    private function byPlace(array $totals, array $parts, array $places): array
    {
        $given = [];

        foreach ($places as $name => $place) {
            $part = $parts[$name];
            // A reference gives its output, and a choice says no value of its own.
            $given[$place] = \is_array($part) ? $part['value'] ?? $part['output'] ?? null : null;
        }

        $rolled = array_map(static function (mixed $total): mixed {
            $total = \is_array($total) ? $total : [];
            $rolls = $total['rolls'] ?? null;

            // Before the floor, the ceiling or the transformation of the total.
            return (\is_array($rolls) ? $rolls[0] ?? null : null) ?? $total['value'] ?? null;
        }, $totals);

        if (array_all($given, static fn (mixed $value, int $place): bool => null === $value || $value === ($rolled[$place] ?? null))) {
            return $totals;
        }

        $ordered = [];

        foreach ($given as $place => $value) {
            $index = array_search($value, $rolled, true);

            if (null !== $value && false !== $index) {
                $ordered[$place] = $totals[$index];
                unset($rolled[$index]);
            }
        }

        foreach (array_keys(array_diff_key($given, $ordered)) as $place) {
            $index = array_key_first($rolled);

            if (null === $index) {
                return $totals;
            }

            $ordered[$place] = $totals[$index];
            unset($rolled[$index]);
        }

        ksort($ordered);

        return $ordered;
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $dice
     */
    private function set(array $node, array $dice, ?int $group, ?int $place, bool $totals): void
    {
        $notation = \is_string($node['notation'] ?? null) ? $node['notation'] : '';
        $read = [];

        foreach ($dice as $die) {
            if (!\is_array($die) || !\is_int($die['value'] ?? null)) {
                continue;
            }

            $face = $die['face'] ?? null;
            $read[] = ['value' => $die['value'], 'face' => \is_string($face) ? $face : null, 'kept' => true === ($die['kept'] ?? null)];
        }

        $listed = \array_slice($read, 0, self::DICE - $this->dice);
        $this->dice += \count($listed);
        $this->partial = $this->partial || \count($listed) < \count($read);

        $this->sets[] = [
            'notation' => $notation,
            'die' => !$totals && 1 === preg_match(self::CUSTOM_DIE, $notation, $match) ? $match[1] : null,
            'dice' => $listed,
            'group' => $group,
            'place' => $place,
            'totals' => $totals,
        ];
    }
}
