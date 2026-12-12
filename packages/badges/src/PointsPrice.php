<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Tilttek\Badges\Exception\InvalidBadge;

/**
 * The points a badge opens against, in a currency of the application — its default one when none is named —, and how
 * it opens. Only points earned count: the application's wallet never counts points bought.
 */
final readonly class PointsPrice
{
    public function __construct(
        public int $amount,
        public Unlock $unlock = Unlock::Gesture,
        public ?string $currency = null,
    ) {
        if ($amount < 1) {
            throw InvalidBadge::because(\sprintf('A badge opens against at least one point; %d is not a price.', $amount));
        }

        if (null !== $currency && 1 !== preg_match('/^[a-z][a-z0-9_]{0,31}$/D', $currency)) {
            throw InvalidBadge::because(\sprintf('"%s" is not a currency code: 1 to 32 lower-case letters, digits and "_", starting with a letter.', $currency));
        }
    }
}
