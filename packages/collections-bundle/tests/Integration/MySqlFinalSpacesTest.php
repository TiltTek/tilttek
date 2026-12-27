<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalChoiceStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCopyStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalLootStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalOpeningStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalChoiceStore::class)]
#[CoversClass(DbalCompletionStore::class)]
#[CoversClass(DbalCopyStore::class)]
#[CoversClass(DbalLootStore::class)]
#[CoversClass(DbalOpeningStore::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    use OnEmptyMySqlTables;
}
