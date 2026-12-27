<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Integration;

use Doctrine\ORM\EntityManager;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\DoctrineTowerDropRepository;
use Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DoctrineTowerDropRepository::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function entityManager(): EntityManager
    {
        return Server::fresh('PHIL_TEST_MYSQL_URL');
    }
}
