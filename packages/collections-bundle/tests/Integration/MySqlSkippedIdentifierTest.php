<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\CollectionsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\SkippedIdentifierTestCase;

#[CoversClass(SkippingCompletionStore::class)]
#[Group('mysql')]
final class MySqlSkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use OnEmptyMySqlTables;
}
