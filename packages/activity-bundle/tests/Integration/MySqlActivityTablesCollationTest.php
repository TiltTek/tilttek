<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivitySchemaListener;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivityTables;

#[CoversClass(ActivityTables::class)]
#[CoversClass(ActivitySchemaListener::class)]
#[Group('mysql')]
final class MySqlActivityTablesCollationTest extends ServerActivityTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_ACTIVITY_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }
}
