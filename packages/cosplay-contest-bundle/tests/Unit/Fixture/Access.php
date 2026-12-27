<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;

/**
 * Who looks, set by the test: "tess" runs every contest named here and opens new ones.
 */
final class Access implements ContestAccess
{
    public ?string $member = null;

    /** @var list<string> */
    public array $contests = ['gala', 'draft'];

    #[Override]
    public function member(): ?string
    {
        return $this->member;
    }

    #[Override]
    public function organizes(string $member, string $contest): bool
    {
        return 'tess' === $member && \in_array($contest, $this->contests, true);
    }

    #[Override]
    public function creates(string $member): bool
    {
        return 'tess' === $member;
    }
}
