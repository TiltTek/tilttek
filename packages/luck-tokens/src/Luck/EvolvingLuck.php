<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Luck;

use Tilttek\LuckTokens\Exception\InvalidTokenRule;

/**
 * The rule by which a roll changes the luck left for the next ones: it cuts the range of the roll in three zones, at
 * two percentages of the way from its lowest to its highest result, and each zone asks for a number of tokens to give
 * or to take. By default the bottom third takes one, the top third gives one and the middle changes nothing; a
 * table that consoles bad rolls gives in the low zone instead.
 *
 * The percentages measure the range, not the odds: on 2d6, the middle third of the range comes up more than a third of
 * the time.
 */
final readonly class EvolvingLuck
{
    /**
     * The most tokens a zone gives or takes.
     */
    public const int MAX_SHIFT = 100;

    /**
     * @param string $rule     the name of the rule, kept in the ledger beside each change it makes
     * @param int    $lowTo    the percentage of the range up to which a result is low, that one included; 0 keeps the
     *                         low zone to the lowest result alone
     * @param int    $highFrom the percentage from which a result is high, that one included; 100 keeps the high zone to
     *                         the highest result alone
     *
     * @throws InvalidTokenRule when a value is not as described
     */
    public function __construct(
        public string $rule,
        public int $lowTo = 33,
        public int $highFrom = 67,
        public int $low = -1,
        public int $middle = 0,
        public int $high = 1,
    ) {
        self::name($rule);

        if ($lowTo < 0 || $highFrom > 100 || $lowTo >= $highFrom) {
            throw InvalidTokenRule::because(\sprintf('The luck rule "%s" has its low zone end before its high zone starts, both from 0 to 100 percent; not %d and %d.', $rule, $lowTo, $highFrom));
        }

        foreach ([$low, $middle, $high] as $shift) {
            if (abs($shift) > self::MAX_SHIFT) {
                throw InvalidTokenRule::because(\sprintf('A zone of the luck rule "%s" gives or takes %d tokens at most; not %d.', $rule, self::MAX_SHIFT, $shift));
            }
        }
    }

    /**
     * @throws InvalidTokenRule when the name is not 1 to 64 characters among a-z, 0-9 and inner "-"
     */
    public static function name(string $rule): string
    {
        if (1 !== preg_match('/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/D', $rule)) {
            throw InvalidTokenRule::because(\sprintf('The name of a luck rule is 1 to 64 characters among a-z, 0-9 and inner "-"; "%s" is not.', mb_substr($rule, 0, 32)));
        }

        return $rule;
    }

    public function zoneOf(Roll $roll): LuckZone
    {
        $position = 100 * ($roll->result - $roll->lowest);
        $range = $roll->highest - $roll->lowest;

        return match (true) {
            $position <= $this->lowTo * $range => LuckZone::Low,
            $position >= $this->highFrom * $range => LuckZone::High,
            default => LuckZone::Middle,
        };
    }

    /**
     * What a roll asks of the holder's tokens, before their balance and their cap bound it.
     */
    public function shiftFor(Roll $roll): LuckShift
    {
        $zone = $this->zoneOf($roll);

        return new LuckShift($this->rule, $zone, match ($zone) {
            LuckZone::Low => $this->low,
            LuckZone::Middle => $this->middle,
            LuckZone::High => $this->high,
        }, $roll);
    }

    /**
     * @return array{rule: string, low_to: int, high_from: int, low: int, middle: int, high: int}
     */
    public function toArray(): array
    {
        return [
            'rule' => $this->rule,
            'low_to' => $this->lowTo,
            'high_from' => $this->highFrom,
            'low' => $this->low,
            'middle' => $this->middle,
            'high' => $this->high,
        ];
    }
}
