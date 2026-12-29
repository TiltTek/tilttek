<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LootTablesBundle\Application\LootReengagements;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;

/**
 * On PostgreSQL, read from `PHIL_TEST_POSTGRESQL_URL`, under its committed reads.
 */
#[CoversClass(LootReengagements::class)]
#[CoversClass(LootDraw::class)]
#[CoversClass(DoctrineLootDrawRepository::class)]
#[Group('postgresql')]
final class PostgreSqlAnswerRaceTest extends ServerAnswerRaceTestCase
{
    #[Override]
    protected function variable(): string
    {
        return 'PHIL_TEST_POSTGRESQL_URL';
    }
}
