<?php

declare(strict_types=1);

namespace Tilttek\PlayLog\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLog\Contract\PlayerConsent;

/**
 * A consent given for the plays of a recorder in some groups, null being a play of no group.
 */
final readonly class Consent implements PlayerConsent
{
    /**
     * @param array<string, array<string, list<string|null>>> $allowed the groups each member allows, by recorder
     */
    public function __construct(private array $allowed)
    {
    }

    #[Override]
    public function allows(string $member, string $recordedBy, ?string $group): bool
    {
        return \in_array($group, $this->allowed[$member][$recordedBy] ?? [], true);
    }
}
