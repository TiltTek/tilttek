<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Rules;

use Override;
use Tilttek\CharacterSheet\Contract\RuleBook;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\SheetRules;

/**
 * The rules of a fixed list of systems, given once.
 */
final readonly class StaticRuleBook implements RuleBook
{
    /** @var array<string, SheetRules> by system */
    private array $rules;

    /**
     * @throws InvalidSheet when two rules are for the same system
     */
    public function __construct(SheetRules ...$rules)
    {
        $bySystem = [];
        foreach ($rules as $one) {
            if (isset($bySystem[$one->systemKey()])) {
                throw InvalidSheet::because(\sprintf('The rules of the system %s are given twice.', $one->systemKey()));
            }

            $bySystem[$one->systemKey()] = $one;
        }

        $this->rules = $bySystem;
    }

    #[Override]
    public function rules(string $system): ?SheetRules
    {
        return $this->rules[$system] ?? null;
    }
}
