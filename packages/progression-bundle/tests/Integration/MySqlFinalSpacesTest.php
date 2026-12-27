<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalExperienceStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalExperienceStore::class)]
#[CoversClass(DbalMilestoneStore::class)]
#[CoversClass(DbalStreakStore::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    use OnEmptyMySqlTables;
}
