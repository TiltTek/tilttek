<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippedIdentifiers;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingStreakStore;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\SkippedIdentifierTestCase;

#[CoversClass(SkippedIdentifiers::class)]
#[CoversClass(SkippingMilestoneStore::class)]
#[CoversClass(SkippingStreakStore::class)]
#[Group('mysql')]
final class MySqlSkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use OnEmptyMySqlTables;
}
