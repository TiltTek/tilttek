<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesSchemaListener;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;

#[CoversClass(BadgesTables::class)]
#[CoversClass(BadgesSchemaListener::class)]
#[Group('mysql')]
final class MySqlBadgesTablesCollationTest extends ServerBadgesTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_BADGES_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }
}
