<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\BinaryKeysListener;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\DoctrineTowerDropRepository;

/**
 * On MySQL 8.4 or MariaDB, read from `PHIL_TEST_MYSQL_URL`, whose default collations fold case and accents.
 */
#[CoversClass(BinaryKeysListener::class)]
#[CoversClass(DoctrineTowerDropRepository::class)]
#[Group('mysql')]
final class MySqlBinaryKeysTest extends ServerBinaryKeysTestCase
{
    #[Override]
    protected function variable(): string
    {
        return 'PHIL_TEST_MYSQL_URL';
    }
}
