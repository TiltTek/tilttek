<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Luck;

use Tilttek\LuckTokens\Exception\InvalidTokenRule;

/**
 * Why a roll changed a holder's tokens, as the ledger keeps it: the rule in force then, the zone the roll fell in, the
 * change that zone asked for, and the roll. The change made is the entry's own: smaller than the one asked when the
 * balance met zero or its cap.
 */
final readonly class LuckShift
{
    private const array FIELDS = ['rule', 'zone', 'asked', 'result', 'lowest', 'highest'];

    /**
     * @throws InvalidTokenRule when the rule is not named as `EvolvingLuck` names one, or the change asked is beyond
     *                          what a zone gives or takes
     */
    public function __construct(
        public string $rule,
        public LuckZone $zone,
        public int $asked,
        public Roll $roll,
    ) {
        EvolvingLuck::name($rule);

        if (abs($asked) > EvolvingLuck::MAX_SHIFT) {
            throw InvalidTokenRule::because(\sprintf('A roll asks for %d tokens at most, given or taken; not %d.', EvolvingLuck::MAX_SHIFT, $asked));
        }
    }

    /**
     * @return array{rule: string, zone: string, asked: int, result: int, lowest: int, highest: int}
     */
    public function toArray(): array
    {
        return [
            'rule' => $this->rule,
            'zone' => $this->zone->value,
            'asked' => $this->asked,
            'result' => $this->roll->result,
            'lowest' => $this->roll->lowest,
            'highest' => $this->roll->highest,
        ];
    }

    /**
     * @param array<array-key, mixed> $values as `toArray()` writes them, in any order
     *
     * @throws InvalidTokenRule when the values are not a change of luck
     */
    public static function fromArray(array $values): self
    {
        $zone = \is_string($values['zone'] ?? null) ? LuckZone::tryFrom($values['zone']) : null;

        if (\count($values) !== \count(self::FIELDS) || !$zone instanceof LuckZone || !\is_string($values['rule'] ?? null) || !\is_int($values['asked'] ?? null)
            || !\is_int($values['result'] ?? null) || !\is_int($values['lowest'] ?? null) || !\is_int($values['highest'] ?? null)) {
            throw InvalidTokenRule::because(\sprintf('The luck of a ledger entry has the fields %s: a text, a zone and integers.', implode(', ', self::FIELDS)));
        }

        return new self($values['rule'], $zone, $values['asked'], new Roll($values['result'], $values['lowest'], $values['highest']));
    }
}
