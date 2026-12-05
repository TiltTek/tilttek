<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit\Donation;

use DateTimeImmutable;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpEconomy\Donation\Identifier;
use Tilttek\LarpEconomy\Donation\Pledge;
use Tilttek\LarpEconomy\Donation\PledgeState;
use Tilttek\LarpEconomy\Exception\DonationRefused;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

#[CoversClass(Pledge::class)]
#[CoversClass(PledgeState::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(DonationRefused::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class PledgeTest extends TestCase
{
    public static function pledge(string $id = 'p1', int $lotSize = 4, int $lots = 1, bool $divisible = false, string $at = '2027-07-01T10:00:00+00:00', string $need = 'ribbons'): Pledge
    {
        return new Pledge($id, $need, ResourceReference::of('character', '7'), $lotSize, $lots, $divisible, new DateTimeImmutable($at));
    }

    public function testAPledgeIsOfferedAndWrittenBack(): void
    {
        $pledge = self::pledge(lotSize: 3, lots: 2);
        $written = ['id' => 'p1', 'need' => 'ribbons', 'donor' => 'character:7', 'lot_size' => 3, 'lots' => 2, 'divisible' => false, 'offered_at' => '2027-07-01T10:00:00+00:00', 'state' => 'offered', 'accepted' => 0];

        self::assertSame(PledgeState::Offered, $pledge->state);
        self::assertSame(6, $pledge->units());
        self::assertSame($written, $pledge->toArray());
        self::assertEquals($pledge, Pledge::fromArray($written));
    }

    public function testAPledgeIsAcceptedInWholeLotsThenReceived(): void
    {
        $accepted = self::pledge(lotSize: 3, lots: 2)->accept(3);

        self::assertSame(PledgeState::Accepted, $accepted->state);
        self::assertSame(3, $accepted->accepted);

        $received = $accepted->receive();

        self::assertSame(PledgeState::Received, $received->state);
        self::assertSame(3, $received->accepted);
        self::assertEquals($received, Pledge::fromArray($received->toArray()));
        self::assertSame(6, self::pledge(lotSize: 3, lots: 2)->accept(6)->accepted);
    }

    public function testADivisiblePledgeIsAcceptedForAnyUnits(): void
    {
        self::assertSame(5, self::pledge(lotSize: 3, lots: 2, divisible: true)->accept(5)->accepted);
        self::assertSame(1, self::pledge(lotSize: 3, lots: 2, divisible: true)->accept(1)->accepted);
    }

    public function testAPledgeIsNotAcceptedForPartOfALot(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" gives 6 units, in whole lots of 3 unless divisible; 4 cannot be taken from it.');

        self::pledge(lotSize: 3, lots: 2)->accept(4);
    }

    public function testAPledgeIsNotAcceptedForMoreThanItGives(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" gives 6 units, in whole lots of 3 unless divisible; 7 cannot be taken from it.');

        self::pledge(lotSize: 3, lots: 2, divisible: true)->accept(7);
    }

    public function testAPledgeIsAcceptedForAtLeastOneUnit(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A pledge is accepted for at least one unit; 0 is not.');

        self::pledge(divisible: true)->accept(0);
    }

    public function testAPledgeIsAcceptedOnce(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is accepted; only an offered pledge is accepted.');

        self::pledge()->accept(4)->accept(4);
    }

    public function testOnlyAnAcceptedPledgeIsReceived(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is offered; only an accepted pledge is received.');

        self::pledge()->receive();
    }

    public function testAPledgeSetAsideNamesNoUnit(): void
    {
        $withdrawn = self::pledge()->accept(4)->withdraw();

        self::assertSame(PledgeState::Withdrawn, $withdrawn->state);
        self::assertSame(0, $withdrawn->accepted);
        self::assertSame(PledgeState::Declined, self::pledge()->decline()->state);
        self::assertSame(PledgeState::Declined, self::pledge()->accept(4)->decline()->state);
        self::assertSame(PledgeState::Withdrawn, self::pledge()->withdraw()->state);
    }

    public function testAReceivedPledgeIsNotWithdrawn(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is received; only an offered or accepted pledge is withdrawn.');

        self::pledge()->accept(4)->receive()->withdraw();
    }

    public function testADeclinedPledgeIsNotDeclinedAgain(): void
    {
        $this->expectException(DonationRefused::class);
        $this->expectExceptionMessageIsOrContains('Pledge "p1" is declined; only an offered or accepted pledge is declined.');

        self::pledge()->decline()->decline();
    }

    public function testPledgesAreOrderedOldestFirstThenByIdentifier(): void
    {
        $older = self::pledge('b', at: '2027-07-01T10:00:00+00:00');
        $newer = self::pledge('a', at: '2027-07-02T10:00:00+00:00');
        $twin = self::pledge('c', at: '2027-07-01T10:00:00+00:00');

        self::assertSame(-1, Pledge::olderFirst($older, $newer));
        self::assertSame(1, Pledge::olderFirst($newer, $older));
        self::assertSame(-1, Pledge::olderFirst($older, $twin));
        self::assertSame(1, Pledge::olderFirst($twin, $older));
        self::assertSame(0, Pledge::olderFirst($older, $older));
    }

    public function testTheBoundsAreAccepted(): void
    {
        self::assertSame(10_000_000, self::pledge(lotSize: 10_000, lots: 1000)->units());
        self::assertSame(1, self::pledge(lotSize: 1, lots: 1)->units());
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidPledges(): iterable
    {
        $pledge = ['id' => 'p1', 'need' => 'ribbons', 'donor' => 'character:7', 'lot_size' => 3, 'lots' => 2, 'divisible' => false, 'offered_at' => '2027-07-01T10:00:00+00:00', 'state' => 'offered', 'accepted' => 0];
        $shape = 'A pledge is read from its "id", "need", "donor", "lot_size", "lots", "divisible", "offered_at", "state" and "accepted", nothing else.';

        yield 'a bad identifier' => [['id' => 'P1'] + $pledge, '"P1" is not the identifier of a pledge'];
        yield 'a bad need' => [['need' => 'a:b'] + $pledge, '"a:b" is not the identifier of a need'];
        yield 'an empty lot' => [['lot_size' => 0] + $pledge, 'A lot holds 1 to 10000 units; pledge "p1" offers lots of 0.'];
        yield 'a lot too large' => [['lot_size' => 10_001] + $pledge, 'A lot holds 1 to 10000 units; pledge "p1" offers lots of 10001.'];
        yield 'no lot' => [['lots' => 0] + $pledge, 'A pledge offers 1 to 1000 lots; pledge "p1" offers 0.'];
        yield 'too many lots' => [['lots' => 1001] + $pledge, 'A pledge offers 1 to 1000 lots; pledge "p1" offers 1001.'];
        yield 'offered with units' => [['accepted' => 3] + $pledge, 'An accepted or received pledge names the units taken, any other none; pledge "p1" is offered with 3.'];
        yield 'accepted without units' => [['state' => 'accepted'] + $pledge, 'An accepted or received pledge names the units taken, any other none; pledge "p1" is accepted with 0.'];
        yield 'received without units' => [['state' => 'received'] + $pledge, 'pledge "p1" is received with 0.'];
        yield 'declined with units' => [['state' => 'declined', 'accepted' => 3] + $pledge, 'pledge "p1" is declined with 3.'];
        yield 'withdrawn with units' => [['state' => 'withdrawn', 'accepted' => 3] + $pledge, 'pledge "p1" is withdrawn with 3.'];
        yield 'negative units' => [['state' => 'accepted', 'accepted' => -3] + $pledge, 'pledge "p1" is accepted with -3.'];
        yield 'part of a lot' => [['state' => 'accepted', 'accepted' => 4] + $pledge, '4 cannot be taken from it.'];
        yield 'more than given' => [['state' => 'accepted', 'accepted' => 9, 'divisible' => true] + $pledge, '9 cannot be taken from it.'];
        yield 'an unknown state' => [['state' => 'lost'] + $pledge, $shape];
        yield 'a state not a text' => [['state' => 1] + $pledge, $shape];
        yield 'no state' => [array_diff_key($pledge, ['state' => true]), $shape];
        yield 'an id not a text' => [['id' => 1] + $pledge, $shape];
        yield 'a need not a text' => [['need' => 1] + $pledge, $shape];
        yield 'a donor not a text' => [['donor' => 7] + $pledge, $shape];
        yield 'a lot size not a whole number' => [['lot_size' => '3'] + $pledge, $shape];
        yield 'lots not a whole number' => [['lots' => 2.0] + $pledge, $shape];
        yield 'divisible not a flag' => [['divisible' => 1] + $pledge, $shape];
        yield 'a moment not a text' => [['offered_at' => 1] + $pledge, $shape];
        yield 'units not a whole number' => [['accepted' => '0'] + $pledge, $shape];
        yield 'an extra key' => [$pledge + ['note' => ''], $shape];
        yield 'a missing key replaced' => [array_diff_key($pledge, ['accepted' => true]) + ['note' => 0], $shape];
        yield 'a moment without zone' => [['offered_at' => '2027-07-01T10:00:00'] + $pledge, '"2027-07-01T10:00:00" is not an RFC 3339 moment such as "2026-12-03T10:00:00+00:00".'];
        yield 'a moment that rolls over' => [['offered_at' => '2027-02-30T10:00:00+00:00'] + $pledge, 'is not an RFC 3339 moment'];
        yield 'a moment in Zulu' => [['offered_at' => '2027-07-01T10:00:00Z'] + $pledge, 'is not an RFC 3339 moment'];
    }

    /**
     * @param array<mixed> $pledge
     */
    #[DataProvider('invalidPledges')]
    public function testAnInvalidPledgeIsRefused(array $pledge, string $message): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains($message);

        Pledge::fromArray($pledge);
    }

    public function testAnUnreadableDonorIsRefusedWithItsCause(): void
    {
        $pledge = self::pledge()->toArray();
        $pledge['donor'] = 'nobody';

        try {
            Pledge::fromArray($pledge);
            self::fail('The donor was read.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidResource::class, $invalidLarpEconomy->getPrevious());
        }
    }

    public function testAMomentInAnotherZoneIsReadBackToTheSameText(): void
    {
        $pledge = self::pledge()->toArray();
        $pledge['offered_at'] = '2027-07-01T06:00:00-04:00';

        self::assertSame('2027-07-01T06:00:00-04:00', Pledge::fromArray($pledge)->toArray()['offered_at']);
    }
}
