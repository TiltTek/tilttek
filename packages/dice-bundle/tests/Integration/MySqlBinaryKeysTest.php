<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\DiceBundle\Infrastructure\Doctrine\BinaryKeysListener;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineDiceMacroRepository;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineRecordedRollRepository;

/**
 * On MySQL 8.4 or MariaDB, read from `PHIL_TEST_MYSQL_URL`, whose default collations fold case and accents.
 */
#[CoversClass(BinaryKeysListener::class)]
#[CoversClass(DoctrineDiceMacroRepository::class)]
#[CoversClass(DoctrineRecordedRollRepository::class)]
#[Group('mysql')]
final class MySqlBinaryKeysTest extends ServerBinaryKeysTestCase
{
    #[Override]
    protected function variable(): string
    {
        return 'PHIL_TEST_MYSQL_URL';
    }
}
