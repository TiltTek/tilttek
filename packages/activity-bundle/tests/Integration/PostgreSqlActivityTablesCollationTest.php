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
#[Group('postgresql')]
final class PostgreSqlActivityTablesCollationTest extends ServerActivityTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_ACTIVITY_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
