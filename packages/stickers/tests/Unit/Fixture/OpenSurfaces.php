<?php

declare(strict_types=1);

namespace Tilttek\Stickers\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Stickers\Contract\SurfacePolicy;

/**
 * A surface policy of tests that lets every holder place on every surface, as a shared board would.
 */
final readonly class OpenSurfaces implements SurfacePolicy
{
    #[Override]
    public function allows(ResourceReference $holder, ResourceReference $surface): bool
    {
        return true;
    }
}
