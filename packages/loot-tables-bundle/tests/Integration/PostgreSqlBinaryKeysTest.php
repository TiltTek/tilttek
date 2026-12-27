<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\BinaryKeysListener;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;

/**
 * On PostgreSQL, read from `PHIL_TEST_POSTGRESQL_URL`, whose default collations are deterministic.
 */
#[CoversClass(BinaryKeysListener::class)]
#[CoversClass(DoctrineLootDrawRepository::class)]
#[Group('postgresql')]
final class PostgreSqlBinaryKeysTest extends ServerBinaryKeysTestCase
{
    #[Override]
    protected function variable(): string
    {
        return 'PHIL_TEST_POSTGRESQL_URL';
    }
}
