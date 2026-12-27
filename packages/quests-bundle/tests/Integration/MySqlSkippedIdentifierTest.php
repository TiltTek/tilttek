<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingObserver;
use Tilttek\QuestsBundle\Tests\Unit\Infrastructure\SkippedIdentifierTestCase;

#[CoversClass(SkippingCompletionStore::class)]
#[CoversClass(SkippingObserver::class)]
#[Group('mysql')]
final class MySqlSkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use OnEmptyMySqlTables;
}
