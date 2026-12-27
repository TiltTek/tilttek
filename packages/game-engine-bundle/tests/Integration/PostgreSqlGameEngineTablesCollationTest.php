<?php

declare(strict_types=1);

namespace Tilttek\GameEngineBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\GameEngineBundle\Infrastructure\Console\SetupCommand;
use Tilttek\GameEngineBundle\Infrastructure\Doctrine\GameEngineSchemaListener;
use Tilttek\GameEngineBundle\Infrastructure\Doctrine\GameEngineTables;

#[CoversClass(GameEngineTables::class)]
#[CoversClass(GameEngineSchemaListener::class)]
#[CoversClass(SetupCommand::class)]
#[Group('postgresql')]
final class PostgreSqlGameEngineTablesCollationTest extends ServerGameEngineTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_GAME_ENGINE_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
