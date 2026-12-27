<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalAwardStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalGrantStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProfileStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProgressStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\Rows;
use Tilttek\BadgesBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalAwardStore::class)]
#[CoversClass(DbalGrantStore::class)]
#[CoversClass(DbalProfileStore::class)]
#[CoversClass(DbalProgressStore::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    use OnEmptyMySqlTables;
}
