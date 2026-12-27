<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\PlayInsightsTables;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\TalliesSchemaListener;

#[CoversClass(PlayInsightsTables::class)]
#[CoversClass(TalliesSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlPlayInsightsTablesCollationTest extends ServerPlayInsightsTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_PLAY_INSIGHTS_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
