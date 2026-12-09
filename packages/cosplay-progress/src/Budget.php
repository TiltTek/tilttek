<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * The money of a project: its currency, an ISO 4217 code, and the amount planned in its minor unit, or none when the
 * maker only counts what they spend.
 */
final readonly class Budget
{
    /** 100 million in the major unit of the currency. */
    public const int MAX_AMOUNT = 10_000_000_000;

    /**
     * @throws InvalidCosplayProgress when the currency is not three capital letters, or the amount is out of its range
     */
    public function __construct(
        public string $currency,
        public ?int $planned = null,
    ) {
        if (1 !== preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw InvalidCosplayProgress::because(\sprintf('A currency is three capital letters, as CAD; "%s" is not.', Text::shown($currency)));
        }

        if (null !== $planned && ($planned < 0 || $planned > self::MAX_AMOUNT)) {
            throw InvalidCosplayProgress::because(\sprintf('The amount planned is 0 to %d in the minor unit of the currency.', self::MAX_AMOUNT));
        }
    }
}
