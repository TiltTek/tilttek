<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Tests\Unit\Fixture;

use Override;
use Tilttek\Kudos\Contract\KudosNotices;

/**
 * Notices another process clears as soon as they are kept.
 */
final readonly class HurriedNotices implements KudosNotices
{
    #[Override]
    public function keep(string $key): void
    {
    }

    #[Override]
    public function isDue(string $key): bool
    {
        return false;
    }

    #[Override]
    public function clear(string $key): void
    {
    }
}
