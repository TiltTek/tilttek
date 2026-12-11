<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateInterval;
use DateTimeImmutable;
use Throwable;
use Tilttek\Badges\Exception\InvalidBadge;

/**
 * How the rarity of a badge is read: the share of the members active over the period who hold it, shown only from a
 * number of active members and of holders on, so that a small site never tells who holds what; and the labels the
 * site declares, each under a share — *rare* under 10 %.
 */
final readonly class RarityScale
{
    public const int DEFAULT_MINIMUM_MEMBERS = 20;

    public const int DEFAULT_MINIMUM_HOLDERS = 5;

    public const string DEFAULT_PERIOD = 'P30D';

    public DateInterval $period;

    /**
     * The labels by the share they are under, from the rarest.
     *
     * @var array<string, float>
     */
    public array $labels;

    /**
     * @param string                  $period an ISO 8601 duration, such as `P30D`
     * @param array<array-key, mixed> $labels each label with the share in percent it is under, above 0 and at most
     *                                        100; a share is labelled by the lowest bound it is under
     */
    public function __construct(
        public int $minimumMembers = self::DEFAULT_MINIMUM_MEMBERS,
        public int $minimumHolders = self::DEFAULT_MINIMUM_HOLDERS,
        string $period = self::DEFAULT_PERIOD,
        array $labels = [],
    ) {
        if ($minimumMembers < 1 || $minimumHolders < 1) {
            throw InvalidBadge::because(\sprintf('A rarity is shown from at least one member and one holder; %d and %d are not minimums.', $minimumMembers, $minimumHolders));
        }

        try {
            $this->period = new DateInterval($period);
        } catch (Throwable $throwable) {
            throw InvalidBadge::because(\sprintf('"%s" is not a period: an ISO 8601 duration, such as "P30D".', $period), $throwable);
        }

        $now = new DateTimeImmutable('@0');

        if ($now->add($this->period) <= $now) {
            throw InvalidBadge::because(\sprintf('The period "%s" of a rarity is longer than nothing.', $period));
        }

        $bounds = [];

        foreach ($labels as $label => $bound) {
            if (!\is_string($label) || '' === trim($label) || (!\is_int($bound) && !\is_float($bound)) || $bound <= 0 || $bound > 100) {
                throw InvalidBadge::because('The labels of a rarity are names, each with the share in percent it is under, above 0 and at most 100.');
            }

            $bounds[$label] = (float) $bound;
        }

        asort($bounds);
        $this->labels = $bounds;
    }

    /**
     * The label of the lowest bound the share is under, or null.
     */
    public function label(float $percent): ?string
    {
        foreach ($this->labels as $label => $bound) {
            if ($percent < $bound) {
                return $label;
            }
        }

        return null;
    }
}
