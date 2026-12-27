<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\BadgesBundle\Infrastructure\Projection\SkippingAwardStore;
use Tilttek\BadgesBundle\Tests\Unit\Infrastructure\SkippedIdentifierTestCase;

#[CoversClass(SkippingAwardStore::class)]
#[Group('mysql')]
final class MySqlSkippedIdentifierTest extends SkippedIdentifierTestCase
{
    use OnEmptyMySqlTables;
}
