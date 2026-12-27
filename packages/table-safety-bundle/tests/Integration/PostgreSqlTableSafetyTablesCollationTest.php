<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetySchemaListener;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;

#[CoversClass(TableSafetyTables::class)]
#[CoversClass(TableSafetySchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlTableSafetyTablesCollationTest extends ServerTableSafetyTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_TABLE_SAFETY_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
