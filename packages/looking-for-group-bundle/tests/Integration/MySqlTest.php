<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(DbalApplicationMessages::class)]
#[CoversClass(DbalRecordLedger::class)]
#[CoversClass(DbalTableDetails::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[CoversClass(LookingForGroupTables::class)]
#[CoversClass(StoredRows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_LOOKING_FOR_GROUP_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }
}
