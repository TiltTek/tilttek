<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsSchemaListener;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;

#[CoversClass(CollectionsTables::class)]
#[CoversClass(CollectionsSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlCollectionsTablesCollationTest extends ServerCollectionsTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_COLLECTIONS_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
