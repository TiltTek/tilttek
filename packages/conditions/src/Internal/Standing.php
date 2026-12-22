<?php

declare(strict_types=1);

namespace Tilttek\Conditions\Internal;

use Tilttek\Conditions\ActiveCondition;
use Tilttek\Conditions\ConditionCatalogue;

/**
 * What a character's conditions come to once its immunities are counted: the applications in force, the conditions they
 * bring, and the immunities, each with the conditions that give it.
 *
 * @internal
 */
final readonly class Standing
{
    /**
     * @param array<int, ActiveCondition> $active     the applications in force, in the order applied
     * @param array<string, list<string>> $implied    the conditions brought and not applied themselves, each with the applied
     *                                                conditions that bring it, in the order met
     * @param array<string, list<string>> $immunities the conditions the character is immune to, each with those that give the
     *                                                immunity: none when it is the character's own alone
     */
    private function __construct(
        public array $active,
        public array $implied,
        public array $immunities,
    ) {
    }

    /**
     * An immunity suspends conditions that may themselves give immunities or bring what gives some, so the conditions in
     * force are computed again until the immunities no longer change. They settle, since the catalogue refuses an
     * immunity that comes back to the condition giving it.
     *
     * @param list<ActiveCondition> $active
     * @param list<string>          $own    the immunities of the character itself
     */
    public static function of(ConditionCatalogue $catalogue, array $active, array $own): self
    {
        $own = array_fill_keys($own, []);
        $next = $own;

        do {
            $immunities = $next;
            $inForce = array_filter($active, static fn (ActiveCondition $one): bool => !isset($immunities[$one->condition]));
            $applied = array_unique(array_map(static fn (ActiveCondition $one): string => $one->condition, $inForce));
            $implied = [];
            foreach ($applied as $condition) {
                foreach ($catalogue->implied([$condition], $immunities) as $brought) {
                    if (!\in_array($brought, $applied, true)) {
                        $implied[$brought][] = $condition;
                    }
                }
            }

            $next = $own;
            foreach ([...$applied, ...array_keys($implied)] as $condition) {
                foreach ($catalogue->find($condition)->immunities ?? [] as $immunity) {
                    $next[$immunity][] = $condition;
                }
            }
        } while ([] !== array_diff_key($next, $immunities) || [] !== array_diff_key($immunities, $next));

        return new self($inForce, $implied, $next);
    }
}
