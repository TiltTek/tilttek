<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Leaderboards\Store\ScoreStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalScoreStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippedMembers;
use Tilttek\LeaderboardsBundle\Infrastructure\Projection\SkippingScoreStore;
use Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Database;

#[CoversClass(SkippingScoreStore::class)]
final class SkippingScoreStoreTest extends ScoreStoreTestCase
{
    protected function store(): ScoreStore
    {
        return new SkippingScoreStore(new DbalScoreStore(Database::connection()), new SkippedMembers('leaderboards'));
    }
}
