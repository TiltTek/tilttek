<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Internal;

use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Panel;

/**
 * The order of the panels on their screen, from their placements: a panel without one keeps its place among the
 * others; a placed panel goes just before or just after the panel it names, those placed on the same side of one panel
 * in the order they were given, each with the panels placed next to it in turn. It runs in linear time.
 *
 * @internal
 */
final class Ordering
{
    private function __construct()
    {
    }

    /**
     * @param list<Panel> $panels distinct keys, in the order given
     *
     * @return list<Panel>
     *
     * @throws InvalidScreen when a placement names a panel the list lacks, or placements loop
     */
    public static function order(array $panels): array
    {
        $byKey = [];
        foreach ($panels as $panel) {
            $byKey[$panel->key] = $panel;
        }

        $roots = [];
        /** @var array{before?: array<string, list<string>>, after?: array<string, list<string>>} $next */
        $next = [];

        foreach ($panels as $panel) {
            $placement = $panel->placement;

            if (null === $placement) {
                $roots[] = $panel->key;

                continue;
            }

            if (!isset($byKey[$placement->panel])) {
                throw InvalidScreen::because(\sprintf('The panel %s is placed %s %s, which the screen lacks.', $panel->key, $placement->side->value, $placement->panel));
            }

            $next[$placement->side->value][$placement->panel][] = $panel->key;
        }

        $ordered = [];
        foreach ($roots as $root) {
            self::emit($root, $byKey, $next, $ordered);
        }

        if (\count($ordered) !== \count($panels)) {
            $left = array_values(array_diff_key($byKey, $ordered));

            throw InvalidScreen::because(\sprintf('The placements of the panels loop through %s.', $left[0]->key));
        }

        return array_values($ordered);
    }

    /**
     * @param array<string, Panel>                                                             $byKey
     * @param array{before?: array<string, list<string>>, after?: array<string, list<string>>} $next
     * @param array<string, Panel>                                                             $ordered
     */
    private static function emit(string $key, array $byKey, array $next, array &$ordered): void
    {
        foreach ($next['before'][$key] ?? [] as $placed) {
            self::emit($placed, $byKey, $next, $ordered);
        }

        $ordered[$key] = $byKey[$key];

        foreach ($next['after'][$key] ?? [] as $placed) {
            self::emit($placed, $byKey, $next, $ordered);
        }
    }
}
