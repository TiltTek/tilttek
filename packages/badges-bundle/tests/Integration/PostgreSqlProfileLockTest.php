<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProfileStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalProfileStore::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlProfileLockTest extends ServerProfileLockTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_BADGES_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }

    #[Override]
    protected static function waitASecond(): string
    {
        return "SET lock_timeout = '1s'";
    }
}
