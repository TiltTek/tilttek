<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomSchemaListener;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomTables;

#[CoversClass(EscapeRoomTables::class)]
#[CoversClass(EscapeRoomSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlEscapeRoomTablesCollationTest extends ServerEscapeRoomTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_ESCAPE_ROOM_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
