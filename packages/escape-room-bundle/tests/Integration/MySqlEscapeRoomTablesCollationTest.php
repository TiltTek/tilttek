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
#[Group('mysql')]
final class MySqlEscapeRoomTablesCollationTest extends ServerEscapeRoomTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_ESCAPE_ROOM_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }
}
