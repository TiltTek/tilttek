<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\Twig;

use Tilttek\Dice\Custom\CustomDice;
use Tilttek\DiceBundle\Infrastructure\Twig\DiceExtension;
use Tilttek\DiceTowerBundle\Application\RollSummary;
use Tilttek\DiceTowerBundle\Application\TowerEntry;

/**
 * What the overlay shows of an entry, as the Stimulus controller writes it for a new one: the roller's name when the
 * page knows it, and for each instruction its expression, its total or what it gave, and every die by the label of its
 * face — what a screen reader says — or its value, and whether it counted; an instruction that gave nothing has no
 * text. The expressions of a group, `{4d6, 3d8}kh1`, are numbered, each with its total, its dice and whether it counted;
 * `dice` holds the dice of the whole instruction, those of a total left out not counted, and `loose` those rolled
 * outside the groups. The labels and texts go through the translator of the dice, when there is one.
 *
 * @phpstan-import-type DiceSet from RollSummary
 *
 * @phpstan-type Die array{label: string, kept: bool}
 * @phpstan-type Group array{number: int, total: int, kept: bool, dice: list<Die>}
 * @phpstan-type Result array{expression: string, total: ?int, text: ?string, dice: list<Die>, groups: list<Group>, loose: list<Die>, partial: bool}
 */
final readonly class TowerView
{
    public function __construct(
        private CustomDice $dice,
        private ?DiceExtension $words = null,
    ) {
    }

    /**
     * The label of every face of every custom die, by die and by face.
     *
     * @return array<string, array<array-key, string>>
     */
    public function faces(): array
    {
        $faces = [];

        foreach ($this->dice->all() as $die) {
            foreach ($die->faces as $face) {
                $faces[$die->name][$face->id] = $this->text($face->label);
            }
        }

        return $faces;
    }

    /**
     * The texts a roll may give, by what it gives — a translation key, `gem.ruby` —, in the language of the page: the
     * labels of the faces, and the words of lists the application names. Those that stay the same are left out.
     *
     * @param list<string> $more
     *
     * @return array<array-key, string>
     */
    public function texts(array $more = []): array
    {
        $texts = [];

        foreach ($this->dice->all() as $die) {
            $more = [...$more, ...array_column($die->faces, 'label')];
        }

        foreach ($more as $text) {
            $word = $this->text($text);

            if ($word !== $text) {
                $texts[$text] = $word;
            }
        }

        return $texts;
    }

    /**
     * @param array<string, string> $names the names of the rollers the page may show, by reference
     *
     * @return array{position: int, roller: ?string, name: ?string, results: list<Result>}
     */
    public function entry(TowerEntry $entry, array $names = []): array
    {
        $faces = $this->faces();
        $results = [];

        foreach ($entry->results as $result) {
            $results[] = [
                'expression' => $result['expression'],
                'total' => $result['total'],
                'text' => $this->output($result['total'], $result['output']),
                ...$this->dice($result['sets'], $faces),
                'partial' => $result['partial'] ?? false,
            ];
        }

        return [
            'position' => $entry->position,
            'roller' => $entry->roller,
            'name' => null === $entry->roller ? null : ($names[$entry->roller] ?? null),
            'results' => $results,
        ];
    }

    /**
     * @param list<DiceSet>                           $sets
     * @param array<string, array<array-key, string>> $faces
     *
     * @return array{dice: list<Die>, groups: list<Group>, loose: list<Die>}
     */
    private function dice(array $sets, array $faces): array
    {
        $dice = [];
        $groups = [];
        $inside = [];
        $loose = [];
        // For each set of totals, by place: the group shown it belongs to, and whether it counts.
        $places = [];

        foreach ($sets as $rank => $set) {
            $place = isset($set['group'], $set['place']) ? $places[$set['group']][$set['place']] ?? null : null;
            $place ??= ['group' => null, 'kept' => true];

            foreach ($set['dice'] as $index => $die) {
                $kept = $place['kept'] && $die['kept'];

                if ($set['totals'] ?? false) {
                    // A group inside another one pours its dice in the expression that holds it.
                    $places[$rank][$index] = ['group' => $place['group'] ?? \count($groups), 'kept' => $kept];

                    if (null === $place['group']) {
                        $groups[] = ['number' => \count($groups) + 1, 'total' => $die['value'], 'kept' => $kept];
                    }

                    continue;
                }

                $label = null === $set['die'] || null === $die['face'] ? null : ($faces[$set['die']][$die['face']] ?? null);
                $shown = ['label' => $label ?? \sprintf('%d', $die['value']), 'kept' => $kept];
                $dice[] = $shown;

                if (null === $place['group']) {
                    $loose[] = $shown;
                } else {
                    $inside[$place['group']][] = $shown;
                }
            }
        }

        return [
            'dice' => $dice,
            'groups' => array_map(static fn (array $group, int $index): array => [...$group, 'dice' => $inside[$index] ?? []], $groups, array_keys($groups)),
            'loose' => [] === $groups ? [] : $loose,
        ];
    }

    /**
     * @param int|string|list<int|string> $output
     */
    private function output(?int $total, int|string|array $output): ?string
    {
        if (null !== $total || \is_int($output)) {
            return null;
        }

        $items = \is_array($output) ? $output : [$output];
        $text = implode(', ', array_map(fn (int|string $item): string => \is_int($item) ? \sprintf('%d', $item) : $this->text($item), $items));

        return '' === $text ? null : $text;
    }

    private function text(string $message): string
    {
        return $this->words?->text($message) ?? $message;
    }
}
