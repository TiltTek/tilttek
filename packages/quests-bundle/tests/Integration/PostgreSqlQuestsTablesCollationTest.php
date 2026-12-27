<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsSchemaListener;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;

#[CoversClass(QuestsTables::class)]
#[CoversClass(QuestsSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlQuestsTablesCollationTest extends ServerQuestsTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_QUESTS_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
