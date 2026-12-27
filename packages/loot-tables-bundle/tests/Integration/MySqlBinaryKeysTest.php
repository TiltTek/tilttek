<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\BinaryKeysListener;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;

/**
 * On MySQL 8.4 or MariaDB, read from `PHIL_TEST_MYSQL_URL`, whose default collations fold case and accents.
 */
#[CoversClass(BinaryKeysListener::class)]
#[CoversClass(DoctrineLootDrawRepository::class)]
#[Group('mysql')]
final class MySqlBinaryKeysTest extends ServerBinaryKeysTestCase
{
    #[Override]
    protected function variable(): string
    {
        return 'PHIL_TEST_MYSQL_URL';
    }
}
