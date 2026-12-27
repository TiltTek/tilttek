<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Internal;

/**
 * Whether the ledger doubts that a holder is outside. `phil/checkin` says it from 0.3.2 on, by the property `toVerify`
 * of its `Attendance`, which the versions accepted before it do not have.
 *
 * @internal
 */
final readonly class Doubt
{
    public static function about(object $attendance): bool
    {
        return true === (get_object_vars($attendance)['toVerify'] ?? null);
    }
}
