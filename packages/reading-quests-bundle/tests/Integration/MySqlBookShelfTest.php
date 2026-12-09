<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure\DbalBookShelfTestCase;

/**
 * The books on a real MySQL server, read from `TILTTEK_READING_QUESTS_TEST_MYSQL_URL`, else from
 * `PHIL_TEST_MYSQL_URL`, which `phil-dev services env` sets.
 */
#[CoversClass(DbalBookShelf::class)]
#[CoversClass(ReadingTables::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlBookShelfTest extends DbalBookShelfTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        return Server::connect('TILTTEK_READING_QUESTS_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL');
    }
}
