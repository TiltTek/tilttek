<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;

/**
 * The member who looks, and those whose shelf nobody else opens.
 */
final class Access implements ShelfAccess
{
    public ?string $member = null;

    /** @var list<string> a closed account, or a member who blocked the one who looks */
    public array $closed = [];

    #[Override]
    public function member(): ?string
    {
        return $this->member;
    }

    #[Override]
    public function opens(?string $viewer, string $owner): bool
    {
        return !\in_array($owner, $this->closed, true);
    }
}
