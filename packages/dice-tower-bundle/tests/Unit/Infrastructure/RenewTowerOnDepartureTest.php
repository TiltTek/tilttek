<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tilttek\DiceTowerBundle\Infrastructure\EventListener\RenewTowerOnDeparture;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Departures;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\RecordingPublisher;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\SeatsLeft;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

#[CoversClass(RenewTowerOnDeparture::class)]
final class RenewTowerOnDepartureTest extends TestCase
{
    public function testEachTableIsRenewedOnce(): void
    {
        $publisher = new RecordingPublisher();
        $tower = new Tower($publisher);
        $listener = new RenewTowerOnDeparture($tower->tower, new Departures());

        $listener(new SeatsLeft('table:7', 'table:8', 'table:7'));
        self::assertSame([['table:7', 0], ['table:8', 0]], $publisher->renewals);
        self::assertSame(1, $tower->drops->generation(Tower::table()));

        $listener(new stdClass());
        self::assertCount(2, $publisher->renewals);
        self::assertSame(0, $tower->drops->generation(Tower::table('9')));
    }
}
