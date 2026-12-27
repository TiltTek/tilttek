<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCatalog;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalContributionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalDuelStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalEnrolmentStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalInvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\QuestsBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalCatalog::class)]
#[CoversClass(DbalCompletionStore::class)]
#[CoversClass(DbalContributionStore::class)]
#[CoversClass(DbalDuelStore::class)]
#[CoversClass(DbalEnrolmentStore::class)]
#[CoversClass(DbalInvitationStore::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    use OnEmptyMySqlTables;
}
