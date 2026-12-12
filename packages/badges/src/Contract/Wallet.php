<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use Phil\Resource\ResourceReference;

/**
 * The member's points, as the application keeps them — `tilttek/points` for one —, for the badges that open against
 * points. Only points earned count: neither points bought nor points given by another member.
 */
interface Wallet
{
    /**
     * The points the member earned in the currency, the default one when none is named, spent or not.
     */
    public function earned(ResourceReference $member, ?string $currency): int;

    /**
     * Spends the points on the redemption, once per key: the same key spends nothing more. False when the member does
     * not have them.
     */
    public function spend(ResourceReference $member, int $amount, string $key, string $redemption, ?string $currency): bool;
}
