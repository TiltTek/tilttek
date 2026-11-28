<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Tests\Unit\Fixture;

use Override;
use Tilttek\TablePresence\Contract\BlockList;

/**
 * The pairs of a member and a viewer they blocked.
 */
final class Blocked implements BlockList
{
    /** @var list<array{string, string}> */
    public array $pairs = [];

    #[Override]
    public function blocks(string $member, string $viewer): bool
    {
        return \in_array([$member, $viewer], $this->pairs, true);
    }
}
