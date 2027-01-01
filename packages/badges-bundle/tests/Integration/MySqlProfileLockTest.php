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
#[Group('mysql')]
final class MySqlProfileLockTest extends ServerProfileLockTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_BADGES_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function waitASecond(): string
    {
        return 'SET SESSION innodb_lock_wait_timeout = 1';
    }
}
