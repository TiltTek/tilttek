<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendarBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\AdventCalendarTables;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\OpeningsSchemaListener;

#[CoversClass(AdventCalendarTables::class)]
#[CoversClass(OpeningsSchemaListener::class)]
#[Group('mysql')]
final class MySqlAdventCalendarTablesCollationTest extends ServerAdventCalendarTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_ADVENT_CALENDAR_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }
}
