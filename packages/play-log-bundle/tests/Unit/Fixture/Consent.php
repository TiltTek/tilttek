<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLog\Contract\PlayerConsent;

/**
 * The members who agreed beforehand to be linked.
 */
final class Consent implements PlayerConsent
{
    /** @var list<string> */
    public array $agreed = [];

    #[Override]
    public function allows(string $member, string $recordedBy): bool
    {
        return \in_array($member, $this->agreed, true);
    }
}
