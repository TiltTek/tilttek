<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Contract;

/**
 * The measures of the characters that the requirements of the activities name — a skill, a rank, a renown —, as the
 * application keeps them.
 */
interface Measures
{
    /**
     * The value of the measure for the character, 0 when it has none.
     */
    public function measure(string $campaign, string $character, string $measure): int;
}
