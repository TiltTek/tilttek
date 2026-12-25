<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit\Memory;

use Phil\Listings\ListingId;
use Phil\Listings\ResponseId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;

#[CoversClass(InMemoryTableDetails::class)]
#[CoversClass(InMemoryApplicationMessages::class)]
#[UsesClass(TableDetails::class)]
#[UsesClass(Seats::class)]
#[UsesClass(Values::class)]
#[UsesClass(ApplicationMessage::class)]
final class InMemoryStoresTest extends TestCase
{
    public function testDetailsAreReadOneByOneOrManyAtOnceUntilReset(): void
    {
        $store = new InMemoryTableDetails();
        $table = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(4));
        $players = new TableDetails(PostKind::Players, ['srd-5.2'], ['en'], Seats::of(2));
        $store->save(ListingId::of('T-1'), $table);
        $store->save(ListingId::of('P-1'), $players);

        self::assertSame($table, $store->get(ListingId::of('T-1')));
        self::assertNull($store->get(ListingId::of('T-2')));
        self::assertSame(['P-1' => $players, 'T-1' => $table], $store->getMany([ListingId::of('P-1'), ListingId::of('T-2'), ListingId::of('T-1')]));
        self::assertSame([], $store->getMany([]));

        $store->reset();

        self::assertNull($store->get(ListingId::of('T-1')));
        self::assertSame([], $store->getMany([ListingId::of('T-1')]));
    }

    public function testDeletingLeavesTheOtherEntriesAndMayRunTwice(): void
    {
        $details = new InMemoryTableDetails();
        $messages = new InMemoryApplicationMessages();
        $table = new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(4));
        $message = ApplicationMessage::of('I would love to join.');

        foreach (['1', '2'] as $id) {
            $details->save(ListingId::of($id), $table);
            $messages->save(ResponseId::of($id), $message);
        }

        for ($time = 0; $time < 2; ++$time) {
            $details->delete(ListingId::of('1'));
            $messages->delete(ResponseId::of('1'));

            self::assertNull($details->get(ListingId::of('1')));
            self::assertSame($table, $details->get(ListingId::of('2')));
            self::assertNull($messages->get(ResponseId::of('1')));
            self::assertSame($message, $messages->get(ResponseId::of('2')));
        }
    }

    public function testMessagesAreKeptByResponseUntilReset(): void
    {
        $store = new InMemoryApplicationMessages();
        $message = ApplicationMessage::of('I would love to join.');
        $store->save(ResponseId::of('R-1'), $message);

        self::assertSame($message, $store->get(ResponseId::of('R-1')));
        self::assertNull($store->get(ResponseId::of('R-2')));

        $store->reset();

        self::assertNull($store->get(ResponseId::of('R-1')));
    }
}
