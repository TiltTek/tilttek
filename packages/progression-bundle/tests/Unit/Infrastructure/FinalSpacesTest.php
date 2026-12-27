<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalExperienceStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalExperienceStore::class)]
#[CoversClass(DbalMilestoneStore::class)]
#[CoversClass(DbalStreakStore::class)]
#[CoversClass(Rows::class)]
final class FinalSpacesTest extends FinalSpacesTestCase
{
    use IgnoringFinalSpaces;
}
