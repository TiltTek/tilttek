<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Contract;

use Tilttek\CharacterSheet\SheetRules;

/**
 * Gives the rules of each game system an application knows. An implementation builds them once — they hold the system
 * and its parsed formulas — and keeps no state between two requests beside them.
 */
interface RuleBook
{
    /**
     * The rules of the system, or null when the application knows none.
     */
    public function rules(string $system): ?SheetRules;
}
