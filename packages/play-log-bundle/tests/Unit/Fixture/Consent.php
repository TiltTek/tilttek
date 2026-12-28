<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLog\Contract\PlayerConsent;

/**
 * The members who agreed beforehand to be linked, each for some groups, null being a play of no group.
 */
final class Consent implements PlayerConsent
{
    /** @var array<string, list<string|null>> */
    public array $agreed = [];

    #[Override]
    public function allows(string $member, string $recordedBy, ?string $group): bool
    {
        return \in_array($group, $this->agreed[$member] ?? [], true);
    }
}
