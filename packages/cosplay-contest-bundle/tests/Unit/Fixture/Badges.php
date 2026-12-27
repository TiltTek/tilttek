<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\CosplayContestBundle\Application\Badge;
use Tilttek\CosplayContestBundle\Application\Contract\BadgeReader;

/**
 * A code "badge-7" or "again-7" is the badge 7; "badge-ada" is held by Ada.
 */
final class Badges implements BadgeReader
{
    /** @var list<string> the codes asked for */
    public array $read = [];

    #[Override]
    public function read(string $contest, string $code): ?Badge
    {
        $this->read[] = $code;

        return 1 === preg_match('/^(?:badge|again)-(\w+)$/D', $code, $match) ? new Badge($match[1], 'ada' === $match[1] ? 'ada' : null) : null;
    }
}
