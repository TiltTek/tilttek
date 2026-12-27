<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Override;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;

/**
 * No member is named nor offered: who logs a play seats themself and guests.
 */
final readonly class NoPlayerDirectory implements PlayerDirectory
{
    #[Override]
    public function names(array $members, string $viewer): array
    {
        return [];
    }

    #[Override]
    public function companions(string $member): array
    {
        return [];
    }
}
