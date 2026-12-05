<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit\Donation;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpEconomy\Donation\Allocation;
use Tilttek\LarpEconomy\Donation\DonationDrive;
use Tilttek\LarpEconomy\Donation\LotMatch;
use Tilttek\LarpEconomy\Donation\Need;
use Tilttek\LarpEconomy\Donation\NeedStatus;
use Tilttek\LarpEconomy\Donation\Pledge;
use Tilttek\LarpEconomy\Donation\PledgeState;
use Tilttek\LarpEconomy\Donation\Receipt;
use Tilttek\LarpEconomy\Event\DonationReceived;
use Tilttek\LarpEconomy\Event\PledgeAccepted;
use Tilttek\LarpEconomy\Exception\DonationRefused;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\LarpEconomy\Tests\Unit\Fixture\RecordingDispatcher;
use Tilttek\Points\Currencies;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Exception\UnknownCurrency;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\Points;

#[CoversClass(DonationDrive::class)]
#[CoversClass(NeedStatus::class)]
#[CoversClass(Receipt::class)]
#[CoversClass(PledgeAccepted::class)]
#[CoversClass(DonationReceived::class)]
#[CoversClass(DonationRefused::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class DonationDriveTest extends TestCase
{
    private Points $points;

    private RecordingDispatcher $events;

    private DonationDrive $drive;

    private Need $ribbons;

    private ResourceReference $aria;

    #[Override]
    protected function setUp(): void
    {
        $this->points = new Points(new InMemoryLedger(), new MockClock('2027-07-14 10:00:00 UTC'), Currencies::fromArray(['xp' => null, 'renown' => null]));
        $this->events = new RecordingDispatcher();
        $this->drive = new DonationDrive($this->points, $this->events);
        $this->ribbons = new Need('ribbons', 'Red ribbons', 6, 2);
        $this->aria = ResourceReference::of('character', '7');
    }

    public function testTheStatusSuggestsTheOfferedPledgesThatMakeTheRest(): void
    {
        $pledges = [PledgeTest::pledge('four', 4, at: '2027-07-01T10:00:00+00:00'), PledgeTest::pledge('three-a', 3, at: '2027-07-02T10:00:00+00:00'), PledgeTest::pledge('three-b', 3, at: '2027-07-03T10:00:00+00:00')];
        $status = $this->drive->status($this->ribbons, $pledges);

        self::assertSame(0, $status->promised);
        self::assertSame(0, $status->received);
        self::assertSame(6, $status->remaining);
        self::assertTrue($status->isOpen());
        self::assertSame($this->ribbons, $status->need);
        self::assertEquals(new LotMatch(6, [new Allocation('three-a', 3), new Allocation('three-b', 3)]), $status->suggestion);
    }

    public function testTheStatusCountsWhatIsPromisedAndReceived(): void
    {
        $pledges = [
            PledgeTest::pledge('a', 1, 2)->accept(2)->receive(),
            PledgeTest::pledge('g', 1, 1)->accept(1)->receive(),
            PledgeTest::pledge('b', 1, 1)->accept(1),
            PledgeTest::pledge('c', 1, 9)->decline(),
            PledgeTest::pledge('d', 3, 1, at: '2027-07-05T10:00:00+00:00'),
            PledgeTest::pledge('e', 1, 1, at: '2027-07-02T10:00:00+00:00'),
            PledgeTest::pledge('f', 2, 1, at: '2027-07-03T10:00:00+00:00'),
        ];
        $status = $this->drive->status($this->ribbons, $pledges);

        self::assertSame(4, $status->promised);
        self::assertSame(3, $status->received);
        self::assertSame(2, $status->remaining);
        self::assertEquals([new Allocation('f', 2)], $status->suggestion?->allocations);
    }

    public function testTheSuggestionReadsTheFirstTwoHundredOfferedPledges(): void
    {
        // The newest pledge comes first: only the order of the moments leaves it out.
        $pledges = [PledgeTest::pledge('late', 3, at: '2027-07-09T10:00:00+00:00'), PledgeTest::pledge('accepted', 1, 1)->accept(1)->receive()];

        for ($i = 0; $i < 200; ++$i) {
            $pledges[] = PledgeTest::pledge('p'.$i, 4, at: \sprintf('2027-07-01T10:%02d:%02d+00:00', intdiv($i, 60), $i % 60));
        }

        self::assertNull($this->drive->status(new Need('ribbons', 'Ribbons', 8, 1), $pledges)->suggestion);
        self::assertSame(1, $this->drive->status(new Need('ribbons', 'Ribbons', 5, 1), $pledges)->suggestion?->pledges());

        array_pop($pledges);

        self::assertEquals([new Allocation('p0', 4), new Allocation('late', 3)], $this->drive->status(new Need('ribbons', 'Ribbons', 8, 1), $pledges)->suggestion?->allocations);
    }

    public function testAFilledOrClosedNeedSuggestsNothing(): void
    {
        $filled = $this->drive->status(new Need('ribbons', 'Ribbons', 2, 1), [PledgeTest::pledge('a', 2)->accept(2), PledgeTest::pledge('b', 2)]);

        self::assertFalse($filled->isOpen());
        self::assertSame(0, $filled->remaining);
        self::assertNull($filled->suggestion);

        $closed = $this->drive->status($this->ribbons->close(), [PledgeTest::pledge('b', 6)]);

        self::assertFalse($closed->isOpen());
        self::assertSame(6, $closed->remaining);
        self::assertNull($closed->suggestion);
        self::assertNull($this->drive->status($this->ribbons, [])->suggestion);
    }

    public function testMoreAcceptedThanNeededLeavesNothingToFill(): void
    {
        self::assertSame(0, new NeedStatus(new Need('ribbons', 'Ribbons', 2, 1), 3, 0, null)->remaining);
    }

    public function testAPledgeOfAnotherNeedIsRefused(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is for need "candles", not "ribbons".');

        $this->drive->status($this->ribbons, [PledgeTest::pledge(need: 'candles')]);
    }

    public function testAPledgeIsAcceptedForWhatFits(): void
    {
        $pledge = PledgeTest::pledge('bag', 4, 3);
        $accepted = $this->drive->accept($this->ribbons, [$pledge], $pledge);

        self::assertSame(PledgeState::Accepted, $accepted->state);
        self::assertSame(4, $accepted->accepted);
        self::assertEquals([new PledgeAccepted('ribbons', 'bag')], $this->events->events);

        $divisible = PledgeTest::pledge('box', 12, divisible: true);

        self::assertSame(6, $this->drive->accept($this->ribbons, [$divisible], $divisible)->accepted);

        $small = PledgeTest::pledge('small', 1, 2, divisible: true);

        self::assertSame(2, $this->drive->accept($this->ribbons, [$small], $small)->accepted);
        self::assertSame(3, $this->drive->accept($this->ribbons, [$divisible], $divisible, 3)->accepted);
    }

    public function testAPledgeIsAcceptedWithinWhatRemains(): void
    {
        $taken = PledgeTest::pledge('a', 4)->accept(4);
        $pledge = PledgeTest::pledge('b', 2, 3);

        self::assertSame(2, $this->drive->accept($this->ribbons, [$taken, $pledge], $pledge)->accepted);
        self::assertSame(2, $this->drive->accept($this->ribbons, [$taken, $pledge], $pledge, 2)->accepted);

        try {
            $this->drive->accept($this->ribbons, [$taken, $pledge], $pledge, 4);
            self::fail('More than remains was accepted.');
        } catch (DonationRefused $donationRefused) {
            self::assertSame('Need "ribbons" lacks 2 units; 4 from pledge "b" do not fit.', $donationRefused->getMessage());
        }

        self::assertCount(2, $this->events->events);
    }

    public function testALotLargerThanWhatRemainsIsRefused(): void
    {
        $taken = PledgeTest::pledge('a', 4)->accept(4);
        $pledge = PledgeTest::pledge('b', 3, 3);

        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Need "ribbons" lacks 2 units; 3 from pledge "b" do not fit.');

        $this->drive->accept($this->ribbons, [$taken, $pledge], $pledge);
    }

    public function testAClosedNeedAcceptsNoPledge(): void
    {
        $pledge = PledgeTest::pledge();

        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Need "ribbons" is closed or filled; no pledge is accepted for it.');

        $this->drive->accept($this->ribbons->close(), [$pledge], $pledge);
    }

    public function testAPledgeOfAnotherNeedIsNotAccepted(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is for need "candles", not "ribbons".');

        $this->drive->accept($this->ribbons, [], PledgeTest::pledge(need: 'candles'));
    }

    public function testTheSuggestionIsAccepted(): void
    {
        $pledges = [PledgeTest::pledge('four', 4, at: '2027-07-01T10:00:00+00:00'), PledgeTest::pledge('three-a', 3, at: '2027-07-02T10:00:00+00:00'), PledgeTest::pledge('three-b', 3, at: '2027-07-03T10:00:00+00:00')];
        $accepted = $this->drive->acceptSuggested($this->ribbons, $pledges);

        self::assertSame(['three-a', 'three-b'], array_map(static fn (Pledge $pledge): string => $pledge->id, $accepted));
        self::assertSame([PledgeState::Accepted, PledgeState::Accepted], array_map(static fn (Pledge $pledge): PledgeState => $pledge->state, $accepted));
        self::assertSame([3, 3], array_map(static fn (Pledge $pledge): int => $pledge->accepted, $accepted));
        self::assertEquals([new PledgeAccepted('ribbons', 'three-a'), new PledgeAccepted('ribbons', 'three-b')], $this->events->events);
    }

    public function testNoSuggestionIsRefused(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('No choice of offered pledges makes the rest of need "ribbons" exactly.');

        $this->drive->acceptSuggested($this->ribbons, [PledgeTest::pledge('four', 4), PledgeTest::pledge('three', 3)]);
    }

    public function testAReceivedPledgeGrantsItsPointsOnce(): void
    {
        $pledge = PledgeTest::pledge('bag', 3)->accept(3);
        $receipt = $this->drive->receive($this->ribbons, $pledge);

        self::assertSame(PledgeState::Received, $receipt->pledge->state);
        self::assertSame(6, $receipt->points);
        self::assertTrue($receipt->new);
        self::assertSame(6, $this->points->balance($this->aria));
        self::assertSame('issuance:larp-economy.donations', $this->points->history($this->aria)[0]->movement->debit->toString());
        self::assertSame('larp-economy.donation:ribbons:bag', $this->points->history($this->aria)[0]->movement->key->value);
        self::assertEquals([new DonationReceived('ribbons', 'bag', 'character:7')], $this->events->events);

        $again = $this->drive->receive($this->ribbons, $pledge);
        $replayed = $this->drive->receive($this->ribbons, $receipt->pledge);

        self::assertFalse($again->new);
        self::assertFalse($replayed->new);
        self::assertSame(6, $replayed->points);
        self::assertSame(6, $this->points->balance($this->aria));
        self::assertCount(3, $this->events->events);
    }

    public function testAClosedNeedStillReceivesWhatWasAccepted(): void
    {
        self::assertTrue($this->drive->receive($this->ribbons->close(), PledgeTest::pledge()->accept(4))->new);
    }

    public function testThePointsAreGrantedInTheCurrencyOfTheNeed(): void
    {
        $this->drive->receive(new Need('ribbons', 'Ribbons', 6, 5, 'renown'), PledgeTest::pledge()->accept(4));

        self::assertSame(20, $this->points->balance($this->aria, 'renown'));
        self::assertSame(0, $this->points->balance($this->aria));
    }

    public function testAnUnknownCurrencyIsLetThrough(): void
    {
        $this->expectException(UnknownCurrency::class);

        $this->drive->receive(new Need('ribbons', 'Ribbons', 6, 5, 'gold'), PledgeTest::pledge()->accept(4));
    }

    public function testANeedWorthNoPointsGrantsNothing(): void
    {
        $receipt = $this->drive->receive(new Need('ribbons', 'Ribbons', 6, 0), PledgeTest::pledge()->accept(4));

        self::assertSame(0, $receipt->points);
        self::assertFalse($receipt->new);
        self::assertSame([], $this->points->history($this->aria));
        self::assertCount(1, $this->events->events);
    }

    public function testAPledgeNotAcceptedIsNotReceived(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is offered; only an accepted pledge is received.');

        $this->drive->receive($this->ribbons, PledgeTest::pledge());
    }

    public function testAPledgeOfAnotherNeedIsNotReceived(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is for need "candles", not "ribbons".');

        $this->drive->receive($this->ribbons, PledgeTest::pledge(need: 'candles')->accept(4));
    }

    public function testAKeyGrantedOtherwiseIsRefused(): void
    {
        $this->points->grant($this->aria, 1, 'larp-economy.donation:ribbons:p1');

        try {
            $this->drive->receive($this->ribbons, PledgeTest::pledge()->accept(4));
            self::fail('The points were granted twice.');
        } catch (DonationRefused $donationRefused) {
            self::assertSame('The points of pledge "p1" are already granted otherwise.', $donationRefused->getMessage());
            self::assertInstanceOf(MovementConflict::class, $donationRefused->getPrevious());
        }

        self::assertSame([], $this->events->events);
    }
}
