<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionSchemaListener;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

#[CoversClass(ProgressionTables::class)]
#[CoversClass(ProgressionSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlProgressionTablesCollationTest extends ServerProgressionTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_PROGRESSION_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
