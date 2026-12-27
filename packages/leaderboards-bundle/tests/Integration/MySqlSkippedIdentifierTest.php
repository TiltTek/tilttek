<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippedMembers;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingLeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingScoreStore;
use Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\SkippedIdentifierTestCase;

#[CoversClass(SkippedMembers::class)]
#[CoversClass(SkippingLeagueStore::class)]
#[CoversClass(SkippingScoreStore::class)]
#[Group('mysql')]
final class MySqlSkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use OnEmptyMySqlTables;
}
