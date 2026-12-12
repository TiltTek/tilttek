<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Leaderboards\Store\ExclusionStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\DbalExclusionStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\LeaderboardsBundle\Tests\Unit\Infrastructure\Database;

#[CoversClass(DbalExclusionStore::class)]
#[CoversClass(Rows::class)]
final class DbalExclusionStoreTest extends ExclusionStoreTestCase
{
    protected function store(): ExclusionStore
    {
        return new DbalExclusionStore(Database::connection());
    }
}
