<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeSchemaListener;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeTables;

#[CoversClass(ExchangeTables::class)]
#[CoversClass(ExchangeSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlExchangeTablesCollationTest extends ServerExchangeTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_EXCHANGE_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
