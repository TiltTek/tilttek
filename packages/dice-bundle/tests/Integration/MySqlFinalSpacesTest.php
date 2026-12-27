<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Integration;

use Doctrine\ORM\EntityManager;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineDiceMacroRepository;
use Tilttek\DiceBundle\Infrastructure\Doctrine\DoctrineRecordedRollRepository;
use Tilttek\DiceBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DoctrineDiceMacroRepository::class)]
#[CoversClass(DoctrineRecordedRollRepository::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function entityManager(): EntityManager
    {
        return Server::fresh('PHIL_TEST_MYSQL_URL');
    }
}
