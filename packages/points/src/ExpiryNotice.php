<?php

declare(strict_types=1);

namespace Tilttek\Points;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Points\Exception\InvalidPoints;

/**
 * The member's points in a currency that expire within the notice period, credit by credit, the first due first: what
 * an expiry notice tells, the exact amount and date, never a vaguer urgency.
 */
final readonly class ExpiryNotice
{
    /**
     * When the first of the points expire.
     */
    public DateTimeImmutable $firstExpiresAt;

    /**
     * @param list<Lot> $lots the credits with points left, each with its end, one at least
     */
    public function __construct(
        public ResourceReference $member,
        public string $currency,
        public array $lots,
    ) {
        $first = null;

        foreach ($lots as $lot) {
            if (!$lot->expiresAt instanceof DateTimeImmutable || $lot->remaining < 1) {
                throw InvalidPoints::because(\sprintf('An expiry notice tells of credits with points left and an end; "%s" is not one.', $lot->key->value));
            }

            $first = min($first ?? $lot->expiresAt, $lot->expiresAt);
        }

        $this->firstExpiresAt = $first ?? throw InvalidPoints::because('An expiry notice tells of one credit at least.');
    }

    /**
     * The points that expire within the notice period.
     */
    public function amount(): int
    {
        return array_sum(array_map(static fn (Lot $lot): int => $lot->remaining, $this->lots));
    }
}
