<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Internal\FormulaParser;
use Tilttek\CharacterSheet\Internal\Text;
use Tilttek\RpgSystems\GameSystem;

/**
 * How the sheets of one game system are computed: the system, whose attributes and bounds the sheets hold, the values
 * derived from them by formulas — a modifier, a defence, a carrying capacity —, those of the derived values that are
 * pools of charges a character spends, and the highest level.
 *
 * A formula reads `level`, the system's attributes whose key a formula can name, the derived values, and `gear.<stat>`,
 * the sum of what the equipped items give to a stat.
 */
final readonly class SheetRules
{
    /** The most derived values of one system. */
    public const int MAX_DERIVED = 200;

    /** The most pools of one system. */
    public const int MAX_POOLS = 32;

    /** The highest level rules allow. */
    public const int MAX_LEVEL = 1_000;

    /** The name a formula reads the level by. */
    public const string LEVEL = 'level';

    /** The prefix of the names a formula reads the equipment by: `gear.armour`. */
    public const string GEAR = 'gear.';

    /** @var array<string, Formula> the formulas, by key, in the order they are computed */
    public array $derived;

    /** @var list<string> the keys of the pools, in the order given */
    public array $pools;

    /** @var list<string> the stats of the equipment the formulas read, without their prefix */
    public array $gear;

    /**
     * @param array<string, string|Formula> $derived  the formulas, by key, in the order they are listed; each key is 1
     *                                                to 64 lowercase letters, digits or "_", neither an attribute of
     *                                                the system, `level`, `gear` nor a function
     * @param list<string>                  $pools    the keys of the derived values that are pools of charges
     * @param int                           $maxLevel the highest level, 1 to 1 000
     *
     * @throws InvalidSheet   when a key is not one or is taken, a pool is not a derived value or comes twice, there
     *                        are too many derived values or pools, or the highest level is out of its bounds
     * @throws InvalidFormula when a formula cannot be read, reads a name the rules do not hold, or depends on itself
     */
    public function __construct(public GameSystem $system, array $derived = [], array $pools = [], public int $maxLevel = 20)
    {
        if ($maxLevel < 1 || $maxLevel > self::MAX_LEVEL) {
            throw InvalidSheet::because(\sprintf('The highest level of the rules is 1 to %d.', self::MAX_LEVEL));
        }

        foreach ($system->attributes() as $attribute) {
            if (self::LEVEL === $attribute->key || str_starts_with($attribute->key, self::GEAR)) {
                throw InvalidSheet::because(\sprintf('The system %s has an attribute "%s", a name the formulas read otherwise.', $system->key, $attribute->key));
            }
        }

        if (\count($derived) > self::MAX_DERIVED) {
            throw InvalidSheet::because(\sprintf('The rules hold %d derived values at most.', self::MAX_DERIVED));
        }

        $formulas = [];
        foreach ($derived as $key => $formula) {
            Text::key($key, 'a derived value');
            if (self::LEVEL === $key || 'gear' === $key || isset(FormulaParser::FUNCTIONS[$key]) || $system->hasAttribute($key)) {
                throw InvalidSheet::because(\sprintf('The derived value "%s" takes a name the formulas already read.', $key));
            }

            $formulas[$key] = $formula instanceof Formula ? $formula : Formula::parse($formula);
        }

        $this->checkPools($formulas, $pools);
        $this->gear = $this->gear($system, $formulas);
        $this->derived = $this->ordered($formulas);
        $this->pools = $pools;
    }

    /**
     * The key of the system the rules compute.
     */
    public function systemKey(): string
    {
        return $this->system->key;
    }

    public function isPool(string $key): bool
    {
        return \in_array($key, $this->pools, true);
    }

    /**
     * The stats of the equipment the formulas read, once each, after checking every other name they read.
     *
     * @param array<string, Formula> $formulas
     *
     * @return list<string>
     *
     * @throws InvalidFormula when a formula reads a name the rules do not hold
     */
    private function gear(GameSystem $system, array $formulas): array
    {
        $gear = [];
        foreach ($formulas as $key => $formula) {
            foreach ($formula->names as $name) {
                if (str_starts_with($name, self::GEAR)) {
                    $gear[substr($name, \strlen(self::GEAR))] = true;
                } elseif (self::LEVEL !== $name && !isset($formulas[$name]) && !$system->hasAttribute($name)) {
                    throw InvalidFormula::because(\sprintf('The formula of "%s" reads "%s", which is neither the level, an attribute of the system, a derived value nor the gear.', $key, $name));
                }
            }
        }

        return array_keys($gear);
    }

    /**
     * @param array<string, Formula> $formulas
     * @param list<string>           $pools
     *
     * @throws InvalidSheet when there are too many pools, or one is not a derived value or comes twice
     */
    private function checkPools(array $formulas, array $pools): void
    {
        if (\count($pools) > self::MAX_POOLS) {
            throw InvalidSheet::because(\sprintf('The rules hold %d pools at most.', self::MAX_POOLS));
        }

        $seen = [];
        foreach ($pools as $pool) {
            if (!isset($formulas[$pool]) || isset($seen[$pool])) {
                throw InvalidSheet::because(\sprintf('The pool "%s" is a derived value of the rules, listed once.', $pool));
            }

            $seen[$pool] = true;
        }
    }

    /**
     * The formulas in an order where each comes after those it reads, the order given otherwise.
     *
     * @param array<string, Formula> $formulas
     *
     * @return array<string, Formula>
     *
     * @throws InvalidFormula when formulas read one another in a loop
     */
    private function ordered(array $formulas): array
    {
        $ordered = [];

        while (\count($ordered) < \count($formulas)) {
            $progress = false;

            foreach ($formulas as $key => $formula) {
                if (isset($ordered[$key])) {
                    continue;
                }

                $waiting = array_filter($formula->names, static fn (string $name): bool => isset($formulas[$name]) && !isset($ordered[$name]));
                if ([] === $waiting) {
                    $ordered[$key] = $formula;
                    $progress = true;
                }
            }

            if (!$progress) {
                $loop = array_keys(array_diff_key($formulas, $ordered));

                throw InvalidFormula::because(\sprintf('The formulas of %s read one another in a loop.', implode(', ', array_map(static fn (string $key): string => '"'.$key.'"', $loop))));
            }
        }

        return $ordered;
    }
}
